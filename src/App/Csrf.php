<?php

declare(strict_types=1);

namespace CraftShop\App;

/**
 * CSRF token kept in the session. Every POST (a form, or AJAX with the X-CSRF-Token header) must send it.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function check(?string $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals(self::token(), $token);
    }
}
