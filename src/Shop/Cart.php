<?php

declare(strict_types=1);

namespace CraftShop\Shop;

/**
 * Session cart. The session holds only the product id, variant and quantity.
 * Prices and stock are always read from the database, so a price changed in the admin panel
 * applies to the cart right away.
 */
final class Cart
{
    /** @var array{items?: array<string, array{product_id: int, variant: ?string, qty: int}>} */
    private array $storage;

    public function __construct(array &$session, private readonly ProductRepository $products)
    {
        $session['cart'] ??= ['items' => []];
        $this->storage = &$session['cart'];
    }

    public static function key(int $productId, ?string $variant): string
    {
        return $productId . ':' . ($variant ?? '');
    }

    /**
     * Adds a product. Returns how many pieces were actually added (fewer when stock runs out).
     *
     * @throws \DomainException with a message for the customer
     */
    public function add(int $productId, int $qty, ?string $variant = null): int
    {
        $product = $this->products->find($productId);
        if (!$product || !$product['active']) {
            throw new \DomainException('This product is no longer in the shop.');
        }
        if ($product['variants'] && !in_array($variant, $product['variants'], true)) {
            throw new \DomainException('Choose a size.');
        }
        if (!$product['variants']) {
            $variant = null;
        }
        if ($qty < 1) {
            throw new \DomainException('Enter a quantity greater than zero.');
        }

        $inCart = $this->quantityOf($productId);
        $added = min($qty, $product['stock'] - $inCart);
        if ($added <= 0) {
            throw new \DomainException($product['stock'] > 0
                ? 'All available pieces are already in your cart.'
                : 'This product is out of stock.');
        }

        $key = self::key($productId, $variant);
        $current = $this->storage['items'][$key]['qty'] ?? 0;
        $this->storage['items'][$key] = ['product_id' => $productId, 'variant' => $variant, 'qty' => $current + $added];
        return $added;
    }

    /** Sets the quantity of a line. 0 removes it. Returns the quantity after the change. */
    public function update(string $key, int $qty): int
    {
        $item = $this->storage['items'][$key] ?? null;
        if ($item === null) {
            throw new \DomainException('This item is no longer in your cart.');
        }
        if ($qty <= 0) {
            $this->remove($key);
            return 0;
        }
        $product = $this->products->find($item['product_id']);
        $otherLines = $this->quantityOf($item['product_id']) - $item['qty'];
        $qty = min($qty, max(0, ($product['stock'] ?? 0) - $otherLines));
        if ($qty === 0) {
            $this->remove($key);
            return 0;
        }
        $this->storage['items'][$key]['qty'] = $qty;
        return $qty;
    }

    public function remove(string $key): void
    {
        unset($this->storage['items'][$key]);
    }

    public function clear(): void
    {
        $this->storage['items'] = [];
    }

    /**
     * Lines with current data from the database. Products deleted or hidden in the admin panel drop out.
     *
     * @return list<array{key: string, product: array<string, mixed>, variant: ?string, qty: int, unit_price: int, total: int}>
     */
    public function lines(): array
    {
        $items = $this->storage['items'] ?? [];
        $products = $this->products->findMany(array_column($items, 'product_id'));

        $lines = [];
        foreach ($items as $key => $item) {
            $product = $products[$item['product_id']] ?? null;
            if (!$product || !$product['active']) {
                $this->remove((string) $key);
                continue;
            }
            $lines[] = [
                'key' => (string) $key,
                'product' => $product,
                'variant' => $item['variant'],
                'qty' => $item['qty'],
                'unit_price' => $product['price'],
                'total' => $product['price'] * $item['qty'],
            ];
        }
        return $lines;
    }

    public function count(): int
    {
        return array_sum(array_column($this->storage['items'] ?? [], 'qty'));
    }

    /** @param list<array{total: int}>|null $lines */
    public function itemsTotal(?array $lines = null): int
    {
        return array_sum(array_column($lines ?? $this->lines(), 'total'));
    }

    private function quantityOf(int $productId): int
    {
        $sum = 0;
        foreach ($this->storage['items'] ?? [] as $item) {
            if ($item['product_id'] === $productId) {
                $sum += $item['qty'];
            }
        }
        return $sum;
    }
}
