<?php

declare(strict_types=1);

use CraftShop\Shop\Cart;
use CraftShop\Shop\CheckoutForm;
use CraftShop\Shop\OrderRepository;
use CraftShop\Shop\ProductRepository;
use CraftShop\Shop\Shipping;

require_once __DIR__ . '/TestCase.php';

final class OrderTest extends DatabaseCase
{
    private const VALID = [
        'customer_name' => 'Jan Kowalski',
        'email' => 'Jan@Example.com',
        'phone' => '600 100 200',
        'street' => 'Lipowa 3',
        'postal_code' => '00-950',
        'city' => 'Warsaw',
        'shipping_method' => 'courier',
        'payment_method' => 'cash_on_delivery',
        'terms' => '1',
    ];

    public function testShippingCost(): void
    {
        Assert::same(1299, Shipping::cost('parcel_locker', 'online', 5000));
        Assert::same(0, Shipping::cost('parcel_locker', 'online', 20000), 'free from 200 zł');
        Assert::same(1699 + 500, Shipping::cost('courier', 'cash_on_delivery', 5000), 'cash on delivery fee');
        Assert::same(500, Shipping::cost('courier', 'cash_on_delivery', 25000), 'the COD fee stays even with free delivery');
        Assert::same(0, Shipping::cost('pickup', 'bank_transfer', 100));
        Assert::true(!Shipping::allows('parcel_locker', 'cash_on_delivery'));
        Assert::same(3000, Shipping::missingForFree(17000));
    }

    public function testCheckoutFormAcceptsValidData(): void
    {
        [$data, $errors] = CheckoutForm::validate(self::VALID);
        Assert::same([], $errors);
        Assert::same('jan@example.com', $data['email']);
        Assert::same('600100200', $data['phone']);
    }

    public function testCheckoutFormReportsErrorsPerField(): void
    {
        [, $errors] = CheckoutForm::validate(['postal_code' => '00950', 'shipping_method' => 'parcel_locker', 'payment_method' => 'cash_on_delivery']);
        foreach (['customer_name', 'email', 'phone', 'street', 'postal_code', 'city', 'payment_method', 'terms'] as $field) {
            Assert::true(isset($errors[$field]), "no error for the $field field");
        }
    }

    public function testPickupDoesNotNeedAddress(): void
    {
        [$data, $errors] = CheckoutForm::validate(['shipping_method' => 'pickup', 'street' => '', 'postal_code' => 'x'] + self::VALID);
        Assert::same([], $errors);
        Assert::same('', $data['postal_code']);
    }

    public function testPlacingOrderTakesStockAndSavesItems(): void
    {
        [$cart, $orders] = $this->services();
        $mug = $this->productId('morning-mug-350-ml');
        $shirt = $this->productId('linen-shirt');
        $cart->add($mug, 2);
        $cart->add($shirt, 1, 'M');
        [$customer] = CheckoutForm::validate(self::VALID);

        $placed = $orders->place($customer, $cart->lines());
        $order = $orders->find($placed['id']);

        Assert::same(sprintf('CS-%s-%04d', date('Y'), $placed['id']), $placed['number']);
        Assert::same(22, $this->stock($mug));
        Assert::same(6, $this->stock($shirt));
        Assert::same(2 * 5900 + 28900, (int) $order['items_total']);
        Assert::same((int) $order['items_total'] + 500, (int) $order['total'], 'free delivery, but the COD fee applies');
        Assert::same('M', $order['items'][1]['variant']);
        Assert::same('new', $order['status']);
    }

    public function testOrderFailsWhenStockRanOutAndChangesNothing(): void
    {
        [$cart, $orders] = $this->services();
        $mug = $this->productId('morning-mug-350-ml');
        $vase = $this->productId('line-vase');
        $cart->add($mug, 1);
        $cart->add($vase, 3);
        // Someone else bought the vase before we clicked "Place order"
        $this->db->query('UPDATE products SET stock = 1 WHERE id = ?', [$vase]);
        $ordersBefore = (int) $this->db->value('SELECT COUNT(*) FROM orders');

        [$customer] = CheckoutForm::validate(self::VALID);
        Assert::throws(DomainException::class, fn () => $orders->place($customer, $cart->lines()), 'sold out');
        Assert::same(24, $this->stock($mug), 'the transaction was rolled back');
        Assert::same($ordersBefore, (int) $this->db->value('SELECT COUNT(*) FROM orders'));
    }

    public function testCancellingReturnsStockAndRestoringTakesItAgain(): void
    {
        [$cart, $orders] = $this->services();
        $jug = $this->productId('milk-jug');
        $cart->add($jug, 2);
        [$customer] = CheckoutForm::validate(['payment_method' => 'online'] + self::VALID);
        $placed = $orders->place($customer, $cart->lines());
        Assert::same('paid', $orders->find($placed['id'])['status'], 'online payment (simulated) is paid at once');

        $orders->updateStatus($placed['id'], 'cancelled');
        Assert::same(5, $this->stock($jug));
        $orders->updateStatus($placed['id'], 'new');
        Assert::same(3, $this->stock($jug));
        Assert::throws(DomainException::class, fn () => $orders->updateStatus($placed['id'], 'lost'));
    }

    /** @return array{Cart, OrderRepository} */
    private function services(): array
    {
        $session = [];
        return [new Cart($session, new ProductRepository($this->db)), new OrderRepository($this->db)];
    }
}
