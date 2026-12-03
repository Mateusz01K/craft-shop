<?php

declare(strict_types=1);

namespace CraftShop\Shop;

use CraftShop\App\Database;

final class ProductRepository
{
    public const SORTS = [
        'featured' => 'Featured',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'newest' => 'Newest',
    ];

    private const ORDER_BY = [
        'featured' => '(p.stock = 0), p.old_price IS NULL, c.position, p.id',
        'price-asc' => 'p.price, p.id',
        'price-desc' => 'p.price DESC, p.id',
        'newest' => 'p.created_at DESC, p.id DESC',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Product list with filters from the page URL.
     *
     * @param array{category?: string, q?: string, sort?: string, available?: bool, promo?: bool, include_inactive?: bool} $filters
     * @return list<array<string, mixed>>
     */
    public function search(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (empty($filters['include_inactive'])) {
            $where[] = 'p.active = 1';
        }
        if (!empty($filters['category'])) {
            $where[] = 'c.slug = :category';
            $params['category'] = $filters['category'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE :q OR p.description LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['available'])) {
            $where[] = 'p.stock > 0';
        }
        if (!empty($filters['promo'])) {
            $where[] = 'p.old_price IS NOT NULL';
        }

        $orderBy = self::ORDER_BY[$filters['sort'] ?? ''] ?? self::ORDER_BY['featured'];
        $sql = 'SELECT p.*, c.slug AS category_slug, c.name AS category_name
                FROM products p JOIN categories c ON c.id = p.category_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY ' . $orderBy;

        return array_map(self::hydrate(...), $this->db->all($sql, $params));
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        $row = $this->db->one(
            'SELECT p.*, c.slug AS category_slug, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ? AND p.active = 1',
            [$slug]
        );
        return $row ? self::hydrate($row) : null;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->one(
            'SELECT p.*, c.slug AS category_slug, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?',
            [$id]
        );
        return $row ? self::hydrate($row) : null;
    }

    /**
     * Products for the cart: one query instead of one per line.
     *
     * @param list<int> $ids
     * @return array<int, array<string, mixed>> keyed by product id
     */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->all(
            "SELECT p.*, c.slug AS category_slug, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id IN ($placeholders)",
            $ids
        );
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['id']] = self::hydrate($row);
        }
        return $result;
    }

    /** @return list<array<string, mixed>> categories with the number of active products */
    public function categories(): array
    {
        return $this->db->all(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.active = 1
             GROUP BY c.id ORDER BY c.position'
        );
    }

    /** @return array<string, mixed>|null */
    public function category(string $slug): ?array
    {
        return $this->db->one('SELECT * FROM categories WHERE slug = ?', [$slug]);
    }

    /** Quick change of one field from the admin table (price, stock, visibility). */
    public function updateField(int $id, string $field, int $value): void
    {
        if (!in_array($field, ['price', 'stock', 'active'], true)) {
            throw new \InvalidArgumentException('This field cannot be changed: ' . $field);
        }
        $this->db->query("UPDATE products SET $field = ? WHERE id = ?", [$value, $id]);
    }

    /**
     * @param array{category_id: int, name: string, description: string, price: int, old_price: ?int, stock: int, variants: list<string>, hue: int, active: bool} $data
     */
    public function save(?int $id, array $data): int
    {
        $params = [
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'],
            'price' => $data['price'],
            'old_price' => $data['old_price'],
            'stock' => $data['stock'],
            'variants' => $data['variants'] ? json_encode($data['variants'], JSON_UNESCAPED_UNICODE) : null,
            'hue' => $data['hue'],
            'active' => $data['active'] ? 1 : 0,
        ];

        if ($id === null) {
            $params['slug'] = $this->uniqueSlug(slugify($data['name']));
            return $this->db->insert(
                'INSERT INTO products (category_id, slug, name, description, price, old_price, stock, variants, hue, active)
                 VALUES (:category_id, :slug, :name, :description, :price, :old_price, :stock, :variants, :hue, :active)',
                $params
            );
        }

        $params['id'] = $id;
        $this->db->query(
            'UPDATE products SET category_id = :category_id, name = :name, description = :description, price = :price,
                old_price = :old_price, stock = :stock, variants = :variants, hue = :hue, active = :active
             WHERE id = :id',
            $params
        );
        return $id;
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base ?: 'product';
        for ($i = 2; $this->db->value('SELECT 1 FROM products WHERE slug = ?', [$slug]); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    /** Database values (SQLite returns text) to proper PHP types. */
    private static function hydrate(array $row): array
    {
        foreach (['id', 'category_id', 'price', 'stock', 'hue'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        $row['old_price'] = $row['old_price'] !== null ? (int) $row['old_price'] : null;
        $row['active'] = (bool) $row['active'];
        $row['variants'] = $row['variants'] ? json_decode($row['variants'], true) : [];
        $row['available'] = $row['stock'] > 0;
        $row['discount'] = $row['old_price'] ? (int) round(100 - $row['price'] * 100 / $row['old_price']) : 0;
        return $row;
    }
}
