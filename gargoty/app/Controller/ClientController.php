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
 
        $clientModel = new Client($this->db);
        
        $clients = $clientModel->findAll();

        $this->app->render('clients/index', [
            'clients' => $clients,
            'titre_page' => 'Liste des clients'
        ]);
    }
}