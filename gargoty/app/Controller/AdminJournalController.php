<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use flight\Engine;
use flight\database\SimplePdo;

class AdminJournalController
{
    private const PAGE_SIZE = 20;
    private const ACTION_LABELS = [
        'email_changed' => 'Adresse e-mail modifiée',
        'email_verified' => 'Adresse e-mail vérifiée',
        'item_hard_deleted' => 'Élément supprimé définitivement',
        'item_restored' => 'Élément restauré depuis la corbeille',
        'item_soft_deleted' => 'Élément placé dans la corbeille',
        'login_blocked_unverified' => 'Connexion refusée : adresse e-mail non vérifiée',
        'login_failed' => 'Échec de connexion',
        'password_reset_completed' => 'Mot de passe réinitialisé',
        'user_role_changed' => 'Rôle du compte modifié',
    ];
    private const ENTITY_LABELS = [
        'categories' => 'Catégorie',
        'clients' => 'Client',
        'products' => 'Produit',
        'user' => 'Compte',
    ];
    private const ROLE_LABELS = [
        'administrateur' => 'Administrateur',
        'gestionnaire' => 'Gestionnaire',
        'utilisateur' => 'Utilisateur',
    ];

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
        $displayEntries = [];
        foreach ($entries as $entry) {
            $displayEntries[] = [
                'created_at' => $entry['created_at'],
                'actor_name' => $entry['actor_name'],
                'actor_user_id' => $entry['actor_user_id'],
                'action' => $entry['action'],
                'action_label' => self::ACTION_LABELS[$entry['action']]
                    ?? $this->humanizeCode((string) $entry['action']),
                'entity_label' => $this->formatEntity(
                    $entry['entity_type'],
                    $entry['entity_id']
                ),
                'details_label' => $this->formatDetails($entry['details']),
            ];
        }

        $actions = $this->auditLog->findActions();
        $actionLabels = [];
        foreach ($actions as $availableAction) {
            $actionLabels[$availableAction] = self::ACTION_LABELS[$availableAction]
                ?? $this->humanizeCode($availableAction);
        }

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
            'entries' => $displayEntries,
            'actions' => $actions,
            'actionLabels' => $actionLabels,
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

    private function formatEntity(?string $type, ?int $id): string
    {
        if ($type === null || $type === '') {
            return '—';
        }

        $label = self::ENTITY_LABELS[$type] ?? $this->humanizeCode($type);
        return $id === null ? $label : $label . ' n°' . $id;
    }

    private function formatDetails(?string $details): string
    {
        if ($details === null || trim($details) === '') {
            return '—';
        }

        $values = json_decode($details, true);
        if (!is_array($values)) {
            return 'Informations complémentaires non disponibles.';
        }

        $labels = [
            'new_role' => 'Nouveau rôle',
            'old_role' => 'Ancien rôle',
        ];
        $formatted = [];
        foreach ($values as $key => $value) {
            $label = $labels[(string) $key] ?? $this->humanizeCode((string) $key);
            if (is_string($value) && isset(self::ROLE_LABELS[$value])) {
                $value = self::ROLE_LABELS[$value];
            } elseif (is_bool($value)) {
                $value = $value ? 'Oui' : 'Non';
            } elseif (is_array($value) || is_object($value)) {
                $value = 'Valeur non affichable';
            } elseif ($value === null) {
                $value = 'Non renseigné';
            }

            $formatted[] = $label . ' : ' . (string) $value;
        }

        return $formatted === [] ? 'Aucun détail supplémentaire.' : implode(' · ', $formatted);
    }

    private function humanizeCode(string $code): string
    {
        return ucfirst(str_replace('_', ' ', $code));
    }
}
