<?php

declare(strict_types=1);

namespace CraftShop\App;

use CraftShop\Shop\OrderRepository;
use CraftShop\Shop\Shipping;

/**
 * Tables and demo data. The schema version lives in PRAGMA user_version,
 * so the migration runs once, on the first request against an empty database.
 */
final class Schema
{
    public const VERSION = 1;

    public static function migrate(Database $db, bool $withDemoData = true): void
    {
        $version = (int) $db->value('PRAGMA user_version');
        if ($version >= self::VERSION) {
            return;
        }

        $db->transaction(function (Database $db) use ($withDemoData): void {
            $db->exec(<<<'SQL'
                CREATE TABLE IF NOT EXISTS categories (
                    id INTEGER PRIMARY KEY,
                    slug TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    position INTEGER NOT NULL DEFAULT 0
                );

                CREATE TABLE IF NOT EXISTS products (
                    id INTEGER PRIMARY KEY,
                    category_id INTEGER NOT NULL REFERENCES categories(id),
                    slug TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    description TEXT NOT NULL DEFAULT '',
                    price INTEGER NOT NULL CHECK (price >= 0),
                    old_price INTEGER CHECK (old_price IS NULL OR old_price > price),
                    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
                    variants TEXT,
                    hue INTEGER NOT NULL DEFAULT 30,
                    active INTEGER NOT NULL DEFAULT 1,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );
                CREATE INDEX IF NOT EXISTS products_category ON products(category_id, active);

                CREATE TABLE IF NOT EXISTS orders (
                    id INTEGER PRIMARY KEY,
                    number TEXT UNIQUE,
                    status TEXT NOT NULL DEFAULT 'new',
                    customer_name TEXT NOT NULL,
                    email TEXT NOT NULL,
                    phone TEXT NOT NULL,
                    street TEXT NOT NULL DEFAULT '',
                    postal_code TEXT NOT NULL DEFAULT '',
                    city TEXT NOT NULL DEFAULT '',
                    notes TEXT NOT NULL DEFAULT '',
                    shipping_method TEXT NOT NULL,
                    payment_method TEXT NOT NULL,
                    items_total INTEGER NOT NULL,
                    shipping_cost INTEGER NOT NULL,
                    total INTEGER NOT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );
                CREATE INDEX IF NOT EXISTS orders_status ON orders(status, created_at);

                CREATE TABLE IF NOT EXISTS order_items (
                    id INTEGER PRIMARY KEY,
                    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
                    product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
                    name TEXT NOT NULL,
                    variant TEXT,
                    unit_price INTEGER NOT NULL,
                    qty INTEGER NOT NULL CHECK (qty > 0)
                );

                CREATE TABLE IF NOT EXISTS settings (
                    key TEXT PRIMARY KEY,
                    value TEXT NOT NULL
                );
                SQL);

            if ($withDemoData) {
                self::seed($db);
            }
            $db->exec('PRAGMA user_version = ' . self::VERSION);
        });
    }

    private static function seed(Database $db): void
    {
        $categories = [
            ['ceramics', 'Ceramics'],
            ['linen', 'Linen & textiles'],
            ['accessories', 'Accessories'],
        ];
        $categoryIds = [];
        foreach ($categories as $i => [$slug, $name]) {
            $categoryIds[$slug] = $db->insert(
                'INSERT INTO categories (slug, name, position) VALUES (?, ?, ?)',
                [$slug, $name, $i]
            );
        }

        // [category, name, description, price, old price, stock, variants, hue, active]
        $products = [
            ['ceramics', 'Morning Mug 350 ml', 'Hand-thrown stoneware mug with a sand-coloured glaze. Dishwasher safe.', 5900, null, 24, null, 25, 1],
            ['ceramics', 'Porridge Bowl', 'Deep bowl for breakfast and soup. 16 cm across, holds about 600 ml.', 6900, 8500, 12, null, 200, 1],
            ['ceramics', 'Dinner Plate 26 cm', 'Matte dinner plate with a raised rim. Every piece is slightly different.', 7900, null, 0, null, 160, 1],
            ['ceramics', 'Milk Jug', 'Small 250 ml jug with a spout that does not drip.', 11900, null, 5, null, 35, 1],
            ['ceramics', 'Line Vase', 'Tall vase with a carved pattern. 24 cm high, glazed inside.', 14900, 17900, 3, null, 12, 1],
            ['linen', 'Linen Apron', 'Heavy linen apron with two pockets and an adjustable neck strap.', 15900, null, 10, ['S/M', 'L/XL'], 90, 1],
            ['linen', 'Linen Tea Towels (2 pcs)', 'Set of two 50×70 cm tea towels. They absorb water well and dry fast.', 4900, null, 40, null, 45, 1],
            ['linen', 'Linen Tablecloth 140×180', 'Stonewashed linen tablecloth, no ironing needed.', 24900, null, 4, null, 210, 1],
            ['linen', 'Linen Shirt', 'Loose unisex linen shirt, mid-thigh length.', 28900, 32900, 7, ['S', 'M', 'L', 'XL'], 330, 1],
            ['accessories', 'Cork Coasters (4 pcs)', 'Round mug coasters, 10 cm across.', 3900, null, 30, null, 30, 1],
            ['accessories', 'Forest Soy Candle', 'Candle in a glass jar, about 40 hours of burning. Smells of pine needles and moss.', 4500, null, 18, null, 120, 1],
            ['accessories', 'Honey Dipper', 'Beech wood honey dipper, 15 cm long.', 1900, null, 50, null, 40, 1],
            ['ceramics', 'Winter Mug (discontinued)', 'Discontinued series. Hidden in the shop, visible only in the admin panel.', 5500, null, 2, null, 220, 0],
        ];

        foreach ($products as [$cat, $name, $desc, $price, $old, $stock, $variants, $hue, $active]) {
            $db->insert(
                'INSERT INTO products (category_id, slug, name, description, price, old_price, stock, variants, hue, active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $categoryIds[$cat], slugify($name), $name, $desc, $price, $old, $stock,
                    $variants ? json_encode($variants, JSON_UNESCAPED_UNICODE) : null, $hue, $active,
                ]
            );
        }

        // A few orders, so the admin panel is not empty.
        $orders = [
            ['Anna Nowak', 'anna@example.com', '600100200', 'parcel_locker', 'online', 'shipped', '-3 days', [[1, null, 2], [10, null, 1]]],
            ['Piotr Zielinski', 'piotr@example.com', '501222333', 'courier', 'cash_on_delivery', 'paid', '-1 days', [[9, 'M', 1]]],
            ['Kasia Wojcik', 'kasia@example.com', '698777111', 'pickup', 'bank_transfer', 'new', '-2 hours', [[2, null, 1], [7, null, 2]]],
        ];
        foreach ($orders as [$name, $email, $phone, $shipping, $payment, $status, $when, $items]) {
            $itemsTotal = 0;
            foreach ($items as [$productId, , $qty]) {
                $itemsTotal += (int) $db->value('SELECT price FROM products WHERE id = ?', [$productId]) * $qty;
            }
            $shippingCost = Shipping::cost($shipping, $payment, $itemsTotal);
            $created = date('Y-m-d H:i:s', strtotime($when));
            $orderId = $db->insert(
                'INSERT INTO orders (status, customer_name, email, phone, street, postal_code, city, shipping_method,
                                     payment_method, items_total, shipping_cost, total, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$status, $name, $email, $phone, '1 Example St', '00-001', 'Warsaw', $shipping, $payment,
                    $itemsTotal, $shippingCost, $itemsTotal + $shippingCost, $created]
            );
            $db->query('UPDATE orders SET number = ? WHERE id = ?', [OrderRepository::numberFor($orderId, $created), $orderId]);
            foreach ($items as [$productId, $variant, $qty]) {
                $product = $db->one('SELECT name, price FROM products WHERE id = ?', [$productId]);
                $db->insert(
                    'INSERT INTO order_items (order_id, product_id, name, variant, unit_price, qty) VALUES (?, ?, ?, ?, ?, ?)',
                    [$orderId, $productId, $product['name'], $variant, $product['price'], $qty]
                );
            }
        }
    }
}
