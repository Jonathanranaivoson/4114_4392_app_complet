<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class ProductController
{
    private Engine $app;
    private Product $products;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->products = new Product($db);
        $this->session = $session;
    }

    public function index(): void
    {
     
        $role = $this->session->get('user_role');
        if (!in_array($role, ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
            return;
        }

        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $totalPages = (int) ceil($this->products->countWithCategory() / $limit);
        $produits = $this->products->findPageWithCategory($limit, $offset);

        $this->app->render('products/index.twig', [
            'produits' => $produits,
            'page' => $page,
            'totalPages' => $totalPages,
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
        ]);
    }
}