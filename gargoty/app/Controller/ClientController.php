<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use flight\database\SimplePdo;
use flight\Engine;
use flight\session;

class ClientController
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

           if ($email !== '' && (new Client($this->db))->findByEmail($email)->isHydrated()) {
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
        $client = new Client($this->db);
        $client->find((int) $id);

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
        $client = new Client($this->db);
        $client->find((int) $id);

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
        $client = new Client($this->db);
        $client->find((int) $id);

        if (!$client->isHydrated() || $client->deleted_at !== null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $client->softDelete();
        $this->session->set('flash_success', 'Le client a été supprimé avec succès.');
        $this->app->redirect('/clients');
    }

    public function restore(string $id): void
    {
        $client = new Client($this->db);
        $client->find((int) $id);

        if (!$client->isHydrated() || $client->deleted_at === null) {
            $this->app->halt(404, 'Client supprimé introuvable.');
            return;
        }

        $client->restore();
        $this->session->set('flash_success', 'Le client a été restauré avec succès.');
        $this->app->redirect('/clients');
    }

}