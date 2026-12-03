<?php

declare(strict_types=1);

use CraftShop\App\Database;
use CraftShop\App\Schema;

/** Shared test database: in-memory SQLite with demo data, fresh for every test. */
abstract class DatabaseCase
{
    protected Database $db;

    public function setUp(): void
    {
        $this->db = Database::sqlite(':memory:');
        Schema::migrate($this->db);
    }

    protected function productId(string $slug): int
    {
        return (int) $this->db->value('SELECT id FROM products WHERE slug = ?', [$slug]);
    }

    protected function stock(int $id): int
    {
        return (int) $this->db->value('SELECT stock FROM products WHERE id = ?', [$id]);
    }
}
