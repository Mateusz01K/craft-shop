<?php

declare(strict_types=1);

namespace CraftShop\Shop;

use CraftShop\App\Database;

final class OrderRepository
{
    public const STATUSES = [
        'new' => 'New',
        'paid' => 'Paid',
        'shipped' => 'Shipped',
        'cancelled' => 'Cancelled',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** Order number shown to the customer, e.g. CS-2026-0007. */
    public static function numberFor(int $id, ?string $createdAt = null): string
    {
        $year = $createdAt ? substr($createdAt, 0, 4) : date('Y');
        return sprintf('CS-%s-%04d', $year, $id);
    }

    /**
     * Saves an order in one transaction: items, stock decrease and the number.
     * Stock is decreased only if enough is left (stock >= qty), so two parallel orders
     * cannot sell the same piece.
     *
     * @param array<string, string> $customer data from CheckoutForm::validate
     * @param list<array{product: array<string, mixed>, variant: ?string, qty: int, unit_price: int}> $lines
     * @return array{id: int, number: string}
     * @throws \DomainException when something ran out of stock
     */
    public function place(array $customer, array $lines): array
    {
        if (!$lines) {
            throw new \DomainException('Your cart is empty.');
        }

        return $this->db->transaction(function (Database $db) use ($customer, $lines): array {
            $itemsTotal = 0;
            foreach ($lines as $line) {
                $updated = $db->query(
                    'UPDATE products SET stock = stock - :qty WHERE id = :id AND active = 1 AND stock >= :qty',
                    ['qty' => $line['qty'], 'id' => $line['product']['id']]
                )->rowCount();
                if ($updated === 0) {
                    throw new \DomainException('"' . $line['product']['name'] . '" has just sold out. Change the quantity in your cart.');
                }
                $itemsTotal += $line['unit_price'] * $line['qty'];
            }

            $shippingCost = Shipping::cost($customer['shipping_method'], $customer['payment_method'], $itemsTotal);
            $orderId = $db->insert(
                'INSERT INTO orders (customer_name, email, phone, street, postal_code, city, notes, shipping_method,
                                     payment_method, items_total, shipping_cost, total, status, created_at)
                 VALUES (:customer_name, :email, :phone, :street, :postal_code, :city, :notes, :shipping_method,
                         :payment_method, :items_total, :shipping_cost, :total, :status, :created_at)',
                $customer + [
                    'items_total' => $itemsTotal,
                    'shipping_cost' => $shippingCost,
                    'total' => $itemsTotal + $shippingCost,
                    // Online payment is simulated: it counts as paid straight away.
                    'status' => $customer['payment_method'] === 'online' ? 'paid' : 'new',
                    'created_at' => date('Y-m-d H:i:s'),
                ]
            );

            foreach ($lines as $line) {
                $db->insert(
                    'INSERT INTO order_items (order_id, product_id, name, variant, unit_price, qty) VALUES (?, ?, ?, ?, ?, ?)',
                    [$orderId, $line['product']['id'], $line['product']['name'], $line['variant'], $line['unit_price'], $line['qty']]
                );
            }

            $number = self::numberFor($orderId);
            $db->query('UPDATE orders SET number = ? WHERE id = ?', [$number, $orderId]);
            return ['id' => $orderId, 'number' => $number];
        });
    }

    /** @return list<array<string, mixed>> */
    public function list(?string $status = null, string $q = ''): array
    {
        $where = [];
        $params = [];
        if ($status !== null && isset(self::STATUSES[$status])) {
            $where[] = 'o.status = :status';
            $params['status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(o.number LIKE :q OR o.customer_name LIKE :q OR o.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        return $this->db->all(
            'SELECT o.*, (SELECT SUM(qty) FROM order_items WHERE order_id = o.id) AS items_count
             FROM orders o' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . '
             ORDER BY o.created_at DESC, o.id DESC',
            $params
        );
    }

    /** @return array<string, mixed>|null order with its lines under the "items" key */
    public function find(int $id): ?array
    {
        $order = $this->db->one('SELECT * FROM orders WHERE id = ?', [$id]);
        return $order ? $this->withItems($order) : null;
    }

    /** @return array<string, mixed>|null */
    public function findByNumber(string $number): ?array
    {
        $order = $this->db->one('SELECT * FROM orders WHERE number = ?', [$number]);
        return $order ? $this->withItems($order) : null;
    }

    public function updateStatus(int $id, string $status): void
    {
        if (!isset(self::STATUSES[$status])) {
            throw new \DomainException('Unknown status.');
        }
        $this->db->transaction(function (Database $db) use ($id, $status): void {
            $current = $db->value('SELECT status FROM orders WHERE id = ?', [$id]);
            if ($current === null) {
                throw new \DomainException('Order not found.');
            }
            if ($current === $status) {
                return;
            }
            // Cancelling puts the goods back in stock; restoring a cancelled order takes them again.
            if ($status === 'cancelled' || $current === 'cancelled') {
                $sign = $status === 'cancelled' ? '+' : '-';
                $items = $db->all('SELECT product_id, qty FROM order_items WHERE order_id = ? AND product_id IS NOT NULL', [$id]);
                foreach ($items as $item) {
                    $changed = $db->query(
                        "UPDATE products SET stock = stock $sign :qty WHERE id = :id" . ($sign === '-' ? ' AND stock >= :qty' : ''),
                        ['qty' => (int) $item['qty'], 'id' => (int) $item['product_id']]
                    )->rowCount();
                    if ($changed === 0) {
                        throw new \DomainException('Cannot restore the order: not enough stock.');
                    }
                }
            }
            $db->query('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);
        });
    }

    /** @return array{orders_today: int, revenue_7d: int, waiting: int, low_stock: int} */
    public function stats(): array
    {
        return [
            'orders_today' => (int) $this->db->value('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [date('Y-m-d 00:00:00')]),
            'revenue_7d' => (int) $this->db->value(
                "SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'cancelled' AND created_at >= ?",
                [date('Y-m-d H:i:s', strtotime('-7 days'))]
            ),
            'waiting' => (int) $this->db->value("SELECT COUNT(*) FROM orders WHERE status IN ('new', 'paid')"),
            'low_stock' => (int) $this->db->value('SELECT COUNT(*) FROM products WHERE active = 1 AND stock < 5'),
        ];
    }

    private function withItems(array $order): array
    {
        $order['items'] = $this->db->all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$order['id']]);
        return $order;
    }
}
