<?php

declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

class LocalMailDelivery
{
    private string $outboxPath;

    public function __construct(?string $outboxPath = null)
    {
        $this->outboxPath = $outboxPath
            ?? dirname(__DIR__, 2) . '/app/log/development-mail/outbox.log';
    }

    public function send(string $recipient, string $subject, string $url): void
    {
        $directory = dirname($this->outboxPath);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le répertoire de la boîte mail locale.');
        }
        if (!chmod($directory, 0700)) {
            throw new RuntimeException('Impossible de protéger le répertoire de la boîte mail locale.');
        }

        $entry = json_encode([
            'created_at' => gmdate('Y-m-d H:i:s'),
            'to' => $recipient,
            'subject' => $subject,
            'url' => $url,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . PHP_EOL;

        if (file_put_contents($this->outboxPath, $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire dans la boîte mail locale.');
        }

        if (!chmod($this->outboxPath, 0600)) {
            throw new RuntimeException('Impossible de protéger la boîte mail locale.');
        }
    }
}
