<?php

declare(strict_types=1);

use CraftShop\App\App;
use CraftShop\App\Database;
use CraftShop\App\Request;
use CraftShop\App\Schema;

// The only PHP file in the public folder. Apache sends every request that is not a file here (FallbackResource).

require dirname(__DIR__) . '/src/bootstrap.php';

$config = require ROOT . '/src/config.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$db = Database::sqlite($config['db_path']);
Schema::migrate($db);

$app = new App($config, $db, require ROOT . '/src/routes.php', $_SESSION);
$app->handle(Request::fromGlobals())->send();
