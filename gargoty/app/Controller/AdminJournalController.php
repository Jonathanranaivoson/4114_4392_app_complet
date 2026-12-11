<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use flight\Engine;
use flight\database\SimplePdo;

class AdminJournalController
{
    private const PAGE_SIZE = 20;

    private Engine $app;
    private AuditLog $auditLog;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->auditLog = new AuditLog($db);
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $action = trim((string) ($query['action'] ?? ''));
        $userIdValue = (string) ($query['user_id'] ?? '');
        $dateFrom = trim((string) ($query['date_from'] ?? ''));
        $dateTo = trim((string) ($query['date_to'] ?? ''));
        $pageValue = (string) ($query['page'] ?? '1');

        $userId = $userIdValue === '' ? 0 : filter_var($userIdValue, FILTER_VALIDATE_INT);
        $page = filter_var($pageValue, FILTER_VALIDATE_INT);
        if (
            $userId === false
            || $userId < 0
            || $page === false
            || $page < 1
            || !$this->isValidOptionalDate($dateFrom)
            || !$this->isValidOptionalDate($dateTo)
            || ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo)
        ) {
            $this->app->halt(400, 'Les filtres du journal sont invalides.');
            return;
        }

        $filters = [
            'action' => $action,
            'user_id' => $userId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
        $total = $this->auditLog->countFiltered($filters);
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $totalPages);
        $entries = $this->auditLog->findPage(
            self::PAGE_SIZE,
            ($page - 1) * self::PAGE_SIZE,
            $filters
        );

        $paginationUrls = [];
        for ($number = 1; $number <= $totalPages; $number++) {
            $paginationUrls[] = [
                'page' => $number,
                'url' => '/admin/journal?' . http_build_query([
                    'action' => $action,
                    'user_id' => $userId > 0 ? $userId : '',
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'page' => $number,
                ]),
            ];
        }

        $this->app->render('admin/journal', [
            'titre_page' => 'Journal des actions sensibles',
            'entries' => $entries,
            'actions' => $this->auditLog->findActions(),
            'users' => $this->auditLog->findUsers(),
            'filters' => $filters,
            'page' => $page,
            'totalPages' => $totalPages,
            'paginationUrls' => $paginationUrls,
        ]);
    }

    private function isValidOptionalDate(string $date): bool
    {
        if ($date === '') {
            return true;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return checkdate($month, $day, $year);
    }
}
