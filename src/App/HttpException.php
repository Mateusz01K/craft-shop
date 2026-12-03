<?php

declare(strict_types=1);

namespace CraftShop\App;

final class HttpException extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message = '',
        public readonly ?string $location = null,
    ) {
        parent::__construct($message);
    }

    public static function notFound(string $message = 'Page not found.'): self
    {
        return new self(404, $message);
    }

    /** Stops the action and redirects, e.g. a signed-out user to the login page. */
    public static function redirect(string $location): self
    {
        return new self(303, '', $location);
    }
}
