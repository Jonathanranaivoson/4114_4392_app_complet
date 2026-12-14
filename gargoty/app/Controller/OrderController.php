<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Order;
use App\Model\Product;
use App\Utils\OrderStatus;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use flight\util\Collection;
use RuntimeException;

class OrderController
{
    private const PAGE_SIZE = 10;

    private const SORT_FIELDS = ['id', 'date', 'client', 'status', 'total'];

    private Engine $app;
    private Session $session;
    private Product $products;
    private Client $clients;
    private Order $orders;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
        $this->products = new Product($db);
        $this->clients = new Client($db);
        $this->orders = new Order($db);
    }

    private function requireStaff(): void
    {
        if (!in_array($this->session->get('user_role'), ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
        }
    }

    public function index(): void
    {
        $this->requireStaff();

        $filters = $this->readListFilters();
        $pageValue = $this->readQueryValue('page');
        $page = $pageValue === '' ? 1 : filter_var($pageValue, FILTER_VALIDATE_INT);

        if ($filters === null || $page === false || $page < 1 || $page > intdiv(PHP_INT_MAX, self::PAGE_SIZE)) {
            $this->app->halt(400, 'Les paramètres de recherche ou de pagination sont invalides.');
            return;
        }

        $total = $this->orders->countFiltered($filters);
        $totalPages = (int) ceil($total / self::PAGE_SIZE);
        $page = $totalPages > 0 ? min($page, $totalPages) : 1;
        $offset = ($page - 1) * self::PAGE_SIZE;
        $commandes = $this->orders->findPageFiltered(self::PAGE_SIZE, $offset, $filters);

        $queryParameters = [
            'search' => $filters['search'],
            'status' => $filters['status'],
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
            'category_id' => $filters['category_id'],
            'sort' => $filters['sort'],
            'direction' => $filters['direction'],
        ];
        $queryParameters = array_filter(
            $queryParameters,
            static fn (string|int $value): bool => $value !== '' && $value !== 0
        );

        $sortUrls = [];
        foreach (self::SORT_FIELDS as $field) {
            $sortParameters = $queryParameters;
            $sortParameters['sort'] = $field;
            $sortParameters['direction'] = (
                $filters['sort'] === $field && $filters['direction'] === 'asc'
            ) ? 'desc' : 'asc';
            $sortUrls[$field] = '/commandes?' . http_build_query($sortParameters);
        }

        $paginationUrls = [];
        for ($number = 1; $number <= $totalPages; $number++) {
            $pageParameters = $queryParameters;
            $pageParameters['page'] = $number;
            $paginationUrls[] = [
                'number' => $number,
                'url' => '/commandes?' . http_build_query($pageParameters),
            ];
        }

        $this->app->render('orders/index.twig', [
            'commandes' => $commandes,
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => $filters,
            'categories' => $this->products->findAllCategories(),
            'sortUrls' => $sortUrls,
            'paginationUrls' => $paginationUrls,
        ]);
    }

    /**
     * @return array{
     *     search:string,
     *     status:string,
     *     date_from:string,
     *     date_to:string,
     *     category_id:int,
     *     sort:string,
     *     direction:string
     * }|null
     */
    private function readListFilters(): ?array
    {
        $search = $this->readQueryValue('search');
        $status = $this->readQueryValue('status');
        $dateFrom = $this->readQueryValue('date_from');
        $dateTo = $this->readQueryValue('date_to');
        $categoryValue = $this->readQueryValue('category_id');
        $sort = $this->readQueryValue('sort');
        $direction = $this->readQueryValue('direction');

        if (
            $search === null
            || $status === null
            || $dateFrom === null
            || $dateTo === null
            || $categoryValue === null
            || $sort === null
            || $direction === null
        ) {
            return null;
        }

        $sort = $sort === '' ? 'date' : $sort;
        $direction = $direction === '' ? 'desc' : strtolower($direction);
        if (
            strlen($search) > 150
            || (
                $status !== ''
                && !array_key_exists($status, OrderStatus::LABELS)
                && !in_array($status, ['engages', Order::STATUS_OVERDUE], true)
            )
            || !in_array($sort, self::SORT_FIELDS, true)
            || !in_array($direction, ['asc', 'desc'], true)
            || !$this->isValidDateFilter($dateFrom)
            || !$this->isValidDateFilter($dateTo)
        ) {
            return null;
        }

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            return null;
        }

        $categoryId = 0;
        if ($categoryValue !== '') {
            $parsedCategoryId = filter_var($categoryValue, FILTER_VALIDATE_INT);
            if (
                $parsedCategoryId === false
                || $parsedCategoryId < 1
                || !$this->products->categoryExists($parsedCategoryId)
            ) {
                return null;
            }
            $categoryId = $parsedCategoryId;
        }

        return [
            'search' => $search,
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'category_id' => $categoryId,
            'sort' => $sort,
            'direction' => $direction,
        ];

    }

    private function readQueryValue(string $key): ?string
    {
        $value = $this->app->request()->query[$key] ?? '';
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        return trim((string) $value);
    }

    private function isValidDateFilter(string $date): bool
    {
        if ($date === '') {
            return true;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return checkdate($month, $day, $year);
    }

    public function show(string $id): void
    {
        $this->requireStaff();

        $orderId = (int) $id;
        if ($orderId <= 0) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $commande = $this->orders->findWithClient($orderId);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $lignes = $this->orders->findLines($orderId);
        $statusHistory = $this->orders->findStatusHistory($orderId);

        $this->app->render('orders/show.twig', [
            'commande' => $commande,
            'lignes' => $lignes,
            'statusHistory' => $statusHistory,
        ]);
    }

    public function create(): void
    {
        $this->requireStaff();

        $this->app->render('orders/create.twig', $this->orderFormData());
    }

    public function store(): void
    {
        $this->requireStaff();
        $userId = $this->authenticatedUserId();

        $data = $this->app->request()->data->getData();
        $clientId = (int) ($data['client_id'] ?? 0);
        $rawLines = $data['lines'] ?? [];

        $errors = [];

        $client = $clientId > 0 ? $this->clients->findById($clientId) : null;
        if ($client === null) {
            $errors['client_id'] = 'Le client est obligatoire.';
        }

        $lines = [];
        if (!is_array($rawLines) || count($rawLines) === 0) {
            $errors['lines'] = 'Au moins une ligne est obligatoire.';
        } else {
            foreach ($rawLines as $idx => $line) {
                if (!is_array($line)) {
                    $errors['lines'] = 'Les lignes de commande sont invalides.';
                    continue;
                }

                $productId = (int) ($line['product_id'] ?? 0);
                $qte = (int) ($line['quantite'] ?? 0);

                if ($productId <= 0) {
                    $errors["lines.$idx.product_id"] = 'Produit obligatoire.';
                    continue;
                }
                if ($qte <= 0) {
                    $errors["lines.$idx.quantite"] = 'La quantité doit être supérieure à 0.';
                    continue;
                }

                $produit = $this->products->findById($productId);
                if ($produit === null) {
                    $errors["lines.$idx.product_id"] = 'Produit inexistant.';
                    continue;
                }
                $productData = $produit->getData();

                $lines[] = [
                    'product_id' => $productId,
                    'quantite' => $qte,
                    'prix_unitaire' => (float) $productData['prix'],
                ];
            }
        }

        if ($errors !== []) {
            $this->app->render(
                'orders/create.twig',
                $this->orderFormData($errors, $data)
            );
            return;
        }

        $total = 0.0;
        foreach ($lines as $l) {
            $total += $l['quantite'] * $l['prix_unitaire'];
        }

        $orderId = $this->orders->createWithLines($clientId, $lines, $total, $userId);
        $this->session->set('flash_success', 'La commande a été créée.');
        $this->app->redirect('/commandes/' . $orderId);
    }

    private function requireGestionnaire(): void
    {
        if ($this->session->get('user_role') !== 'gestionnaire') {
            $this->app->halt(403, 'Accès non autorisé.');
        }
    }

    private function canEditOrder(Collection $commande): bool
    {
        $role = $this->session->get('user_role');
        if (!in_array($role, ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
            return false;
        }

        if (!OrderStatus::isEditable((string) $commande['statut'])) {
            $this->app->halt(409, 'Cette commande ne peut plus être modifiée.');
            return false;
        }

        if (
            $role === 'utilisateur'
            && (int) $commande['user_id'] !== $this->authenticatedUserId()
        ) {
            $this->app->halt(403, 'Vous ne pouvez modifier que vos propres commandes.');
            return false;
        }

        return true;
    }

    public function edit(string $id): void
    {
        $this->requireStaff();
        $orderId = (int) $id;
        if ($orderId <= 0) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $commande = $this->orders->findWithClient($orderId);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        if (!$this->canEditOrder($commande)) {
            return;
        }

        $this->app->render('orders/edit.twig', [
            'commande' => $commande,
            'lignes'   => $this->orders->findLines($orderId),
            'clients'  => $this->clients->findAllForOrderForm(),
            'produits' => $this->products->findAllForOrderForm(),
            'errors'   => [],
            'old'      => [],
        ]);
    }

    public function update(string $id): void
    {
        $this->requireStaff();
        $orderId = (int) $id;
        if ($orderId <= 0) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $commande = $this->orders->findWithClient($orderId);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        if (!$this->canEditOrder($commande)) {
            return;
        }

        $data = $this->app->request()->data->getData();
        $clientId = (int) ($data['client_id'] ?? 0);
        $rawLines = $data['lines'] ?? [];

        $errors = [];
        $client = $clientId > 0 ? $this->clients->findById($clientId) : null;
        if ($client === null) {
            $errors['client_id'] = 'Le client est obligatoire.';
        }

        $lines = [];

        if (!is_array($rawLines) || count($rawLines) === 0) {
            $errors['lines'] = 'Au moins une ligne est obligatoire.';
        } else {
            foreach ($rawLines as $idx => $line) {
                if (!is_array($line)) {
                    $errors['lines'] = 'Les lignes de commande sont invalides.';
                    continue;
                }
                $productId = (int) ($line['product_id'] ?? 0);
                $qte = (int) ($line['quantite'] ?? 0);

                if ($productId <= 0) {
                    $errors["lines.$idx.product_id"] = 'Produit obligatoire.';
                    continue;
                }
                if ($qte <= 0) {
                    $errors["lines.$idx.quantite"] = 'La quantité doit être supérieure à 0.';
                    continue;
                }

                $produit = $this->products->findById($productId);
                if ($produit === null) {
                    $errors["lines.$idx.product_id"] = 'Produit inexistant.';
                    continue;
                }
                $productData = $produit->getData();

                $lines[] = [
                    'product_id'    => $productId,
                    'quantite'      => $qte,
                    'prix_unitaire' => (float) $productData['prix'],
                ];
            }
        }

        if ($errors !== []) {
            $formData = $this->orderFormData($errors, $data);
            $formData['commande'] = $commande;
            $formData['lignes'] = $this->orders->findLines($orderId);
            $this->app->render('orders/edit.twig', $formData);
            return;
        }

     
        $total = 0.0;
        foreach ($lines as $l) {
            $total += $l['quantite'] * $l['prix_unitaire'];
        }

        $this->orders->updateWithLines(
            $orderId,
            $clientId,
            $lines,
            $total,
            $this->authenticatedUserId(),
            $this->session->get('user_role') === 'gestionnaire'
        );
        $this->session->set('flash_success', 'La commande a été mise à jour.');
        $this->app->redirect('/commandes/' . $orderId);
    }

    public function validate(string $id): void
    {
        $this->changeStatus($id, OrderStatus::VALIDEE, 'La commande a été validée.');
    }

    public function deliver(string $id): void
    {
        $this->changeStatus($id, OrderStatus::LIVREE, 'La commande a été marquée comme livrée.');
    }

    public function cancel(string $id): void
    {
        $this->changeStatus($id, OrderStatus::ANNULEE, 'La commande a été annulée.');
    }

    private function changeStatus(string $id, string $status, string $successMessage): void
    {
        $this->requireGestionnaire();

        $orderId = (int) $id;
        if ($orderId <= 0) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        if ($this->orders->findWithClient($orderId) === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        try {
            $this->orders->changeStatus($orderId, $status, $this->authenticatedUserId());
        } catch (RuntimeException $e) {
            $this->session->set('flash_error', $e->getMessage());
            $this->app->redirect('/commandes/' . $orderId);
            return;
        }

        $this->session->set('flash_success', $successMessage);
        $this->app->redirect('/commandes/' . $orderId);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     * @return array<string, mixed>
     */
    private function orderFormData(array $errors = [], array $old = []): array
    {
        return [
            'clients' => $this->clients->findAllForOrderForm(),
            'produits' => $this->products->findAllForOrderForm(),
            'errors' => $errors,
            'old' => $old,
        ];
    }

    private function authenticatedUserId(): int
    {
        $value = $this->session->get('user_id');
        if (!is_int($value) && !is_string($value)) {
            $this->app->halt(403, 'Session utilisateur invalide.');
            return 0;
        }

        $userId = filter_var($value, FILTER_VALIDATE_INT);
        if ($userId === false || $userId < 1) {
            $this->app->halt(403, 'Session utilisateur invalide.');
            return 0;
        }

        return $userId;
    }

}