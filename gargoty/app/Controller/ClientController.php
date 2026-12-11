<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\session;

class ClientController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session; 
    private AuditLog $auditLog;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->auditLog = new AuditLog($db);
    }

     public function index(): void
    {
        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        
        $limite = 5; 
        $offset = ($page - 1) * $limite;
        $clientModel = new Client($this->db);
        $totalClients = $clientModel->countActive();
        
       
        $totalPages = (int) ceil($totalClients / $limite);

        $clients = $clientModel->findActivePage($limite, $offset);

      
        $this->app->render('clients/index', [
            'clients' => $clients,
            'titre_page' => 'Liste des clients',
            'page' => $page,
            'totalPages' => $totalPages
        ]);
    }

        
    public function show(string $id): void
    {
       
        $client = (new Client($this->db))->findActiveById((int) $id);

        if (!$client->isHydrated()) {
            $this->app->halt(404, 'Désolé, ce client n\'existe pas.');
            return;
        }

        
        $this->app->render('clients/show', [
            'client' => $client,
            'titre_page' => 'Fiche Client : ' . $client->nom
        ]);
    }
        
    public function create(): void
    {
        $this->app->render('clients/create', [
            'titre_page' => 'Ajouter un client'
        ]);
    }

    
    public function store(): void
    {
        
        $data = $this->app->request()->data;
        
        $nom = trim((string) ($data['nom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));

        
        $errors = [];
        
        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }
        
        if ($telephone === '') {
            $errors['telephone'] = 'Le numéro de téléphone est obligatoire.';
        }

        
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Le format de l\'adresse email est invalide.';
        }

       
        if (!empty($errors)) {
            $this->app->render('clients/create', [
                'titre_page' => 'Ajouter un client',
                'errors' => $errors,
                'old' => ['nom' => $nom, 'email' => $email, 'telephone' => $telephone]
            ]);
            return;
        }

           if ($email !== '' && (new Client($this->db))->emailExists($email)) {
            $this->app->render('clients/create', [
                'titre_page' => 'Ajouter un client',
                'errors' => ['email' => 'Cette adresse email est déjà utilisée.'],
                'old' => ['nom' => $nom, 'email' => $email, 'telephone' => $telephone]
            ]);
            return;
        }


        $client = new Client($this->db);
        $client->nom = $nom;
        $client->email = ($email !== '') ? $email : null; 
        $client->telephone = $telephone;
        $client->save();

       
        $this->app->redirect('/clients');
    }

    
       
    public function edit(string $id): void
    {
        $client = (new Client($this->db))->findActiveById((int) $id);

        if (!$client->isHydrated()) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->app->render('clients/edit', [
            'client' => $client,
            'titre_page' => 'Modifier le client'
        ]);
    }

   
    public function update(string $id): void
    {
        $client = (new Client($this->db))->findActiveById((int) $id);

        if (!$client->isHydrated()) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

      
        $data = $this->app->request()->data;
        $nom = trim((string) ($data['nom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));

        
        $errors = [];
        
        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }
        if ($telephone === '') {
            $errors['telephone'] = 'Le numéro de téléphone est obligatoire.';
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Le format de l\'adresse email est invalide.';
        }

       
        if (!empty($errors)) {
         
            $client->nom = $nom;
            $client->email = $email;
            $client->telephone = $telephone;

            $this->app->render('clients/edit', [
                'client' => $client,
                'titre_page' => 'Modifier le client',
                'errors' => $errors
            ]);
            return;
        }

       
        $client->nom = $nom;
        $client->email = ($email !== '') ? $email : null; 
        $client->telephone = $telephone;
        $client->save();

        
        $this->app->redirect('/clients');
    }

    public function delete(string $id): void
    {
        $client = (new Client($this->db))->findActiveById((int) $id);

        if (!$client->isHydrated() || $client->deleted_at !== null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        // Vérification métier : commandes actives ?
        $hasActiveOrders = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM orders
            WHERE client_id = ? AND statut IN ('brouillon', 'validee')",
            [(int) $id]
        ) > 0;

        if ($hasActiveOrders) {
            $this->session->set(
                'flash_error',
                'Impossible de supprimer ce client : il a des commandes en cours ou validées.'
            );
            $this->app->redirect('/clients');
            return;
        }

        if (!(new Client($this->db))->softDelete((int) $id)) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->auditLog->record(
            (int) $this->session->get('user_id'),
            'item_soft_deleted',
            'clients',
            (int) $id
        );
        $this->session->set('flash_success', 'Le client a été archivé.');
        $this->app->redirect('/clients');
    }

}