<?php

declare(strict_types=1);

// Shared startup for the app (public/index.php) and the tests (tests/run.php).

define('ROOT', dirname(__DIR__));

date_default_timezone_set('Europe/Warsaw');

spl_autoload_register(static function (string $class): void {
    $prefix = 'CraftShop\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';
