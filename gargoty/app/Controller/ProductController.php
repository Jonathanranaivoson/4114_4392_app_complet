<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use App\Model\AuditLog;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class ProductController
{
    private Engine $app;
    private Product $products;
    private Session $session;
    private SimplePdo $db;
    private AuditLog $auditLog;

   public function __construct(Engine $app, SimplePdo $db, Session $session)
{
    $this->app = $app;
    $this->db = $db;
    $this->products = new Product($db);
    $this->session = $session;
    $this->auditLog = new AuditLog($db);
}
    public function index(): void
    {
     
        $role = $this->session->get('user_role');
        if (!in_array($role, ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
            return;
        }

        $stockFilter = $this->app->request()->query['stock'] ?? '';
        if (!is_string($stockFilter) || !in_array($stockFilter, ['', 'bas'], true)) {
            $this->app->halt(400, 'Le filtre de stock est invalide.');
            return;
        }

        $lowStockOnly = $stockFilter === 'bas';
        $maxStock = $lowStockOnly ? Product::LOW_STOCK_THRESHOLD : null;
        $page = $this->listPage($this->app->request()->query['page'] ?? 1);
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $totalPages = (int) ceil($this->products->countWithCategory($maxStock) / $limit);
        $produits = $this->products->findPageWithCategory($limit, $offset, $maxStock);

        $this->app->render('products/index.twig', [
            'produits' => $produits,
            'page' => $page,
            'totalPages' => $totalPages,
            'lowStockOnly' => $lowStockOnly,
        ]);
    }

    public function show(string $id): void
    {
        $role = $this->session->get('user_role');
        if (!in_array($role, ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
            return;
        }

        $productId = (int) $id;
        if ($productId <= 0) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $produit = $this->products->findWithCategory($productId);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->app->render('products/show.twig', [
            'produit' => $produit,
            'returnPage' => $this->listPage($this->app->request()->query['page'] ?? 1),
        ]);
    }


/**
 * @param array<string, mixed> $data
 * @return array{
 *     0: array{nom: string, description: string|null, prix: float, stock: int, categorie_id: int},
 *     1: array<string, string>
 * }
 */
private function validateProduct(array $data): array
{
    $nom = trim((string) ($data['nom'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $prixRaw = (string) ($data['prix'] ?? '');
    $stockRaw = (string) ($data['stock'] ?? '');
    $categorieId = (int) ($data['categorie_id'] ?? 0);

    $errors = [];

    if ($nom === '') {
        $errors['nom'] = 'Le nom est obligatoire.';
    }

    if ($prixRaw === '' || filter_var($prixRaw, FILTER_VALIDATE_FLOAT) === false) {
        $errors['prix'] = 'Le prix doit être un nombre.';
    } elseif ((float) $prixRaw < 0) {
        $errors['prix'] = 'Le prix doit être positif ou nul.';
    }

    if ($stockRaw === '' || filter_var($stockRaw, FILTER_VALIDATE_INT) === false) {
        $errors['stock'] = 'Le stock doit être un entier.';
    } elseif ((int) $stockRaw < 0) {
        $errors['stock'] = 'Le stock doit être positif ou nul.';
    }

    if ($categorieId <= 0 || !$this->products->categoryExists($categorieId)) {
        $errors['categorie_id'] = 'La catégorie est obligatoire et doit exister.';
    }

    return [
        [
            'nom' => $nom,
            'description' => $description !== '' ? $description : null,
            'prix' => (float) $prixRaw,
            'stock' => (int) $stockRaw,
            'categorie_id' => $categorieId,
        ],
        $errors,
    ];
}

public function create(): void
{
    $this->requireGestionnaire();

    $this->app->render('products/create.twig', [
        'categories' => $this->products->findAllCategories(),
        'errors' => [],
        'old' => [],
        'returnPage' => $this->listPage($this->app->request()->query['page'] ?? 1),
    ]);
}

public function store(): void
{
    $this->requireGestionnaire();

    $data = $this->app->request()->data->getData();
    $returnPage = $this->listPage($data['return_page'] ?? 1);
    [$values, $errors] = $this->validateProduct($data);

    if ($errors !== []) {
        $this->app->render('products/create.twig', [
            'categories' => $this->products->findAllCategories(),
            'errors' => $errors,
            'old' => $data,
            'returnPage' => $returnPage,
        ]);
        return;
    }

    $product = new Product($this->db);
    $product->nom = $values['nom'];
    $product->description = $values['description'];
    $product->prix = $values['prix'];
    $product->stock = $values['stock'];
    $product->categorie_id = $values['categorie_id'];
    $product->save();

    $this->session->set('flash_success', 'Le produit a été créé.');
    $this->app->redirect('/produits' . $this->pageQuery($returnPage));
}

public function edit(string $id): void
{
    $this->requireGestionnaire();

    $productId = (int) $id;
    if ($productId <= 0) {
        $this->app->halt(404, 'Produit introuvable.');
        return;
    }

    $produit = $this->products->findWithCategory($productId);
    if ($produit === null) {
        $this->app->halt(404, 'Produit introuvable.');
        return;
    }

    $this->app->render('products/edit.twig', [
        'produit' => $produit,
        'categories' => $this->products->findAllCategories(),
        'errors' => [],
        'old' => [],
        'returnPage' => $this->listPage($this->app->request()->query['page'] ?? 1),
    ]);
}

public function update(string $id): void
{
    $this->requireGestionnaire();

    $productId = (int) $id;
    if ($productId <= 0) {
        $this->app->halt(404, 'Produit introuvable.');
        return;
    }

    $existing = $this->products->findWithCategory($productId);
    if ($existing === null) {
        $this->app->halt(404, 'Produit introuvable.');
        return;
    }

    $data = $this->app->request()->data->getData();
    $returnPage = $this->listPage($data['return_page'] ?? 1);
    [$values, $errors] = $this->validateProduct($data);

    if ($errors !== []) {
        $this->app->render('products/edit.twig', [
            'produit' => $existing,
            'categories' => $this->products->findAllCategories(),
            'errors' => $errors,
            'old' => $data,
            'returnPage' => $returnPage,
        ]);
        return;
    }

    $product = new Product($this->db);
    $product->find($productId);
    $product->nom = $values['nom'];
    $product->description = $values['description'];
    $product->prix = $values['prix'];
    $product->stock = $values['stock'];
    $product->categorie_id = $values['categorie_id'];
    $product->save();

    $this->session->set('flash_success', 'Le produit a été mis à jour.');
    $this->app->redirect('/produits/' . $productId . $this->pageQuery($returnPage));
}

    public function delete(string $id): void
    {
        $this->requireGestionnaire();

        $returnPage = $this->listPage(
            $this->app->request()->data->getData()['return_page'] ?? 1
        );
        $productId = (int) $id;
        if ($productId <= 0) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $produit = $this->products->findWithCategory($productId);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        if ($this->products->hasActiveOrderLines($productId)) {
            $this->session->set(
                'flash_error',
                'Impossible d’archiver ce produit : il est utilisé dans des commandes en cours ou validées.'
            );
            $this->app->redirect('/produits' . $this->pageQuery($returnPage));
            return;
        }

        if (!$this->products->softDelete($productId)) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->auditLog->record(
            (int) $this->session->get('user_id'),
            'item_soft_deleted',
            'products',
            $productId
        );
        $this->session->set('flash_success', 'Le produit a été archivé.');
        $this->app->redirect('/produits' . $this->pageQuery($returnPage));
    }

    private function requireGestionnaire(): void
    {
        if ($this->session->get('user_role') !== 'gestionnaire') {
            $this->app->halt(403, 'Accès non autorisé.');
        }
    }

    private function listPage(mixed $value): int
    {
        $page = filter_var($value, FILTER_VALIDATE_INT);
        return is_int($page) && $page > 0 ? $page : 1;
    }

    private function pageQuery(int $page): string
    {
        return $page > 1 ? '?page=' . $page : '';
    }

}