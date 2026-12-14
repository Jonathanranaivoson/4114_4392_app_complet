<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Order;
use App\Model\Product;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class DashboardController
{
    private Engine $app;
    private Session $session;
    private Order $orders;
    private Product $products;

    public function __construct(Engine $app, Session $session, SimplePdo $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->orders = new Order($db);
        $this->products = new Product($db);
    }

    public function index(): void
    {
        $role = $this->session->get('user_role');

        if ($role === 'administrateur') {
            $this->app->redirect('/admin/dashboard');
            return;
        }
        if (!in_array($role, ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès non autorisé.');
            return;
        }

        $today = date('Y-m-d');
        $errors = [];

        if ($role === 'gestionnaire') {
            [$start, $end, $errors] = $this->resolvePeriod($today);
        } else {
            $start = $end = $today;
        }

        $data = [
            'start'           => $start,
            'end'             => $end,
            'errors'          => $errors,
            'canChoosePeriod' => $role === 'gestionnaire',
            'ordersInPeriod'  => $this->orders->countEngagedBetween($start, $end),
            'pendingOrders'   => $this->orders->countPending(),
            'lowStockProducts' => $this->products->countWithCategory(Product::LOW_STOCK_THRESHOLD),
            'lowStockThreshold' => Product::LOW_STOCK_THRESHOLD,
            'overdueOrders' => $this->orders->countOverdueValidated(),
        ];

        if ($role === 'gestionnaire') {
            $filters = [
                'search'      => '',
                'status'      => 'engages',
                'date_from'   => $start,
                'date_to'     => $end,
                'category_id' => 0,
                'sort'        => 'date',
                'direction'   => 'desc',
            ];

            $data['ordersInPeriod']  = $this->orders->countFiltered($filters);
            $data['revenueInPeriod'] = $this->orders->sumFiltered($filters);
            $data['listUrl'] = '/commandes?' . http_build_query(
                array_filter($filters, fn ($v) => $v !== '' && $v !== 0)
            );

            $evolution = $this->orders->dailyEvolutionBetween($start, $end);
            $data['chartLabels']  = json_encode(array_column($evolution, 'jour'));
            $data['chartRevenue'] = json_encode(array_column($evolution, 'ca'));
            $data['chartOrders']  = json_encode(array_column($evolution, 'commandes'));
        }

        $this->app->render('dashboard.twig', $data);

    }

    /**
     * @return array{0:string, 1:string, 2:array<string,string>}
     */
    private function resolvePeriod(string $today): array
    {
        $startRaw = trim((string) ($this->app->request()->query['start'] ?? ''));
        $endRaw   = trim((string) ($this->app->request()->query['end'] ?? ''));

        $start = $startRaw !== '' ? $startRaw : $today;
        $end   = $endRaw   !== '' ? $endRaw   : $today;

        $errors = [];
        if (!$this->isValidDate($start)) $errors['start'] = 'Date de début invalide.';
        if (!$this->isValidDate($end))   $errors['end']   = 'Date de fin invalide.';

        if ($errors === [] && $start > $end) {
            $errors['end'] = 'La date de fin doit être après la date de début.';
        }
        if ($errors === [] && (strtotime($end) - strtotime($start)) > 366 * 86400) {
            $errors['end'] = 'La période ne peut pas dépasser un an.';
        }

        if ($errors !== []) {
            return [$today, $today, $errors];
        }
        return [$start, $end, []];
    }

    private function isValidDate(string $value): bool
    {
        $d = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }
}
