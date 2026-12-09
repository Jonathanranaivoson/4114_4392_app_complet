<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Order;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class DashboardController
{
    private Engine $app;
    private Session $session;
    private Order $orders;

    public function __construct(Engine $app, Session $session, SimplePdo $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->orders = new Order($db);
    }

    public function index(): void
    {
        $role = $this->session->get('user_role');
        if (!in_array($role, ['utilisateur', 'gestionnaire' , 'administrateur'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
            return;
        }

        $this->app->render('dashboard.twig', [
            'ordersToday' => $this->orders->countEngagedOnDate(date('Y-m-d')),
        ]);
    }
}
