<?php
declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class ProductController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
     
        $role = $this->session->get('user_role');
        if (!in_array($role, ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
            return;
        }

        // 2. Pagination
        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $total = (int) $this->db->fetchField(
            'SELECT COUNT(*) AS total
             FROM products p
             INNER JOIN categories c ON c.id = p.categorie_id'
        );

        $totalPages = (int) ceil($total / $limit);

        
        $produits = $this->db->fetchAll(
            'SELECT p.id, p.nom, p.description, p.prix, p.stock,
                    c.nom AS categorie_nom
             FROM products p
             INNER JOIN categories c ON c.id = p.categorie_id
             ORDER BY c.nom ASC, p.nom ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

       
        $this->app->render('products/index.twig', [
            'produits' => $produits,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }
}