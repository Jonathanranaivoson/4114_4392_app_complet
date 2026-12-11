<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\CsrfToken;
use flight\Engine;

class CsrfMiddleware
{
    private Engine $app;
    private CsrfToken $csrfToken;

    public function __construct(Engine $app, CsrfToken $csrfToken)
    {
        $this->app = $app;
        $this->csrfToken = $csrfToken;
    }

    public function before(): bool
    {
        $request = $this->app->request();
        if (strtoupper((string) $request->method) !== 'POST') {
            return true;
        }

        if (!$this->csrfToken->isValid($request->data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'La vérification de sécurité a échoué. Rechargez la page et réessayez.');
            return false;
        }

        return true;
    }
}
