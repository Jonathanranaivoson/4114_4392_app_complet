<?php
declare(strict_types=1);

namespace App\Utils;

final class OrderStatus
{
    public const BROUILLON = 'brouillon';
    public const VALIDEE   = 'validee';
    public const LIVREE    = 'livree';
    public const ANNULEE   = 'annulee';

    public const LABELS = [
        self::BROUILLON => 'Brouillon',
        self::VALIDEE   => 'Validée',
        self::LIVREE    => 'Livrée',
        self::ANNULEE   => 'Annulée',
    ];

    /** @var array<string, array<int, string>> */
    private const TRANSITIONS = [
        self::BROUILLON => [self::VALIDEE, self::ANNULEE],
        self::VALIDEE   => [self::LIVREE, self::ANNULEE],
        self::LIVREE    => [],
        self::ANNULEE   => [],
    ];

    public static function label(string $statut): string
    {
        return self::LABELS[$statut] ?? $statut;
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public static function isEditable(string $statut): bool
    {
        return $statut === self::BROUILLON;
    }
}