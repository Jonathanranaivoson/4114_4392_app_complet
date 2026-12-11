<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

class CsrfToken
{
    private const SESSION_KEY = '_csrf_token';

    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (is_string($token) && strlen($token) === 64) {
            return $token;
        }

        $token = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $token);

        return $token;
    }

    public function isValid(mixed $providedToken): bool
    {
        return is_string($providedToken)
            && hash_equals($this->token(), $providedToken);
    }
}
