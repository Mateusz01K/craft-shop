<?php

declare(strict_types=1);

namespace CraftShop\Shop;

/**
 * Delivery and payment methods. A real shop would get carrier prices from an integration;
 * here they are constants, but the rest (free delivery over a threshold, cash on delivery
 * only with a courier or pickup) works like in a real shop.
 */
final class Shipping
{
    public const FREE_FROM = 20000;

    public const METHODS = [
        'parcel_locker' => ['label' => 'InPost parcel locker', 'price' => 1299, 'free' => true, 'cod' => false, 'address' => true, 'eta' => '1–2 working days'],
        'courier' => ['label' => 'DPD courier', 'price' => 1699, 'free' => true, 'cod' => true, 'address' => true, 'eta' => '1–2 working days'],
        'pickup' => ['label' => 'Pickup at the workshop', 'price' => 0, 'free' => false, 'cod' => true, 'address' => false, 'eta' => 'next day'],
    ];

    public const PAYMENTS = [
        'online' => ['label' => 'Online payment (simulated)', 'fee' => 0, 'needs_cod' => false],
        'bank_transfer' => ['label' => 'Bank transfer', 'fee' => 0, 'needs_cod' => false],
        'cash_on_delivery' => ['label' => 'Cash on delivery', 'fee' => 500, 'needs_cod' => true],
    ];

    public static function cost(string $method, string $payment, int $itemsTotal): int
    {
        $shipping = self::METHODS[$method] ?? throw new \InvalidArgumentException('Unknown delivery method: ' . $method);
        $price = ($shipping['free'] && $itemsTotal >= self::FREE_FROM) ? 0 : $shipping['price'];
        return $price + (self::PAYMENTS[$payment]['fee'] ?? 0);
    }

    public static function allows(string $method, string $payment): bool
    {
        return isset(self::METHODS[$method], self::PAYMENTS[$payment])
            && (!self::PAYMENTS[$payment]['needs_cod'] || self::METHODS[$method]['cod']);
    }

    /** How much is missing to free delivery (0 when the threshold is reached). */
    public static function missingForFree(int $itemsTotal): int
    {
        return max(0, self::FREE_FROM - $itemsTotal);
    }
}
