<?php

declare(strict_types=1);

// Settings come from environment variables (docker-compose.yml), with defaults for local work.

return [
    'debug' => getenv('APP_DEBUG') === '1',
    'db_path' => getenv('DB_PATH') ?: ROOT . '/data/craft-shop.sqlite',
    'admin_password' => getenv('ADMIN_PASSWORD') ?: 'demo123',
    'base_url' => rtrim(getenv('BASE_URL') ?: 'http://localhost:8380', '/'),
];
