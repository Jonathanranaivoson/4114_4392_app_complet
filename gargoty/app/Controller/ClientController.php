<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use flight\database\SimplePdo;
use flight\Engine;

class ClientController
{
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

     public function index(): void
    {
        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        
        $limite = 5; 
        $offset = ($page - 1) * $limite;
        $clientModel = new Client($this->db);
        $totalClients = $clientModel->count();
        
       
        $totalPages = (int) ceil($totalClients / $limite);

        $clients = $clientModel->limit($limite)->offset($offset)->findAll();

      
        $this->app->render('clients/index', [
            'clients' => $clients,
            'titre_page' => 'Liste des clients',
            'page' => $page,
            'totalPages' => $totalPages
        ]);
    }

        
    public function show(string $id): void
    {
       
        $client = new Client($this->db);
        $client->find((int) $id);

        if (!$client->isHydrated()) {
            $this->app->halt(404, 'Désolé, ce client n\'existe pas.');
            return;
        }

        
        $this->app->render('clients/show', [
            'client' => $client,
            'titre_page' => 'Fiche Client : ' . $client->nom
        ]);
    }

}