<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Order;
use App\Model\Product;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class OrderController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private Product $products;
    private Client $clients;
    private Order $orders;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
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

        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $search = trim((string) ($this->app->request()->query['search'] ?? ''));

        $total = $this->orders->countWithClient($search);
        $totalPages = (int) ceil($total / $limit);
        $commandes = $this->orders->findPageWithClient($limit, $offset, $search);

        $this->app->render('orders/index.twig', [
            'commandes' => $commandes,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
        ]);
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

        $this->app->render('orders/show.twig', [
            'commande' => $commande,
            'lignes' => $lignes,
        ]);
    }

    public function create(): void
    {
        $this->requireStaff();

        $this->app->render('orders/create.twig', [
            'clients' => $this->db->fetchAll('SELECT id, nom FROM clients ORDER BY nom ASC'),
            'produits' => $this->db->fetchAll('SELECT id, nom, prix, stock FROM products ORDER BY nom ASC'),
            'errors' => [],
            'old' => [],
        ]);
    }

    public function store(): void
    {
        $this->requireStaff();

        $data = $this->app->request()->data->getData();
        $clientId = (int) ($data['client_id'] ?? 0);
        $rawLines = $data['lines'] ?? [];

        $errors = [];

        $client = $clientId > 0 ? $this->clients->findById($clientId) : null;
        if ($client === null) {
            $errors['client_id'] = 'Le client est obligatoire.';
        }

        $lines = [];
        $requestedQuantities = [];
        $lineIndexesByProduct = [];
        $productStocks = [];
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
                $requestedQuantities[$productId] = ($requestedQuantities[$productId] ?? 0) + $qte;
                $lineIndexesByProduct[$productId][] = $idx;
                $productStocks[$productId] = (int) $productData['stock'];
            }
        }

        foreach ($requestedQuantities as $productId => $requestedQuantity) {
            if ($requestedQuantity > $productStocks[$productId]) {
                foreach ($lineIndexesByProduct[$productId] as $idx) {
                    $errors["lines.$idx.quantite"] = 'Stock insuffisant (disponible : '
                        . $productStocks[$productId] . ').';
                }
            }
        }

        if ($errors !== []) {
            $this->app->render('orders/create.twig', [
                'clients' => $this->db->fetchAll('SELECT id, nom FROM clients ORDER BY nom ASC'),
                'produits' => $this->db->fetchAll('SELECT id, nom, prix, stock FROM products ORDER BY nom ASC'),
                'errors' => $errors,
                'old' => $data,
            ]);
            return;
        }

        $total = 0.0;
        foreach ($lines as $l) {
            $total += $l['quantite'] * $l['prix_unitaire'];
        }

        $orderId = $this->orders->createWithLines($clientId, $lines, $total);
        $this->app->redirect('/commandes/' . $orderId);
    }
}