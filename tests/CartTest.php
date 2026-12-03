<?php

declare(strict_types=1);

use CraftShop\Shop\Cart;
use CraftShop\Shop\ProductRepository;

require_once __DIR__ . '/TestCase.php';

final class CartTest extends DatabaseCase
{
    private array $session = [];
    private Cart $cart;

    public function setUp(): void
    {
        parent::setUp();
        $this->session = [];
        $this->cart = new Cart($this->session, new ProductRepository($this->db));
    }

    public function testAddsAndMergesSameProduct(): void
    {
        $mug = $this->productId('morning-mug-350-ml');
        $this->cart->add($mug, 2);
        $this->cart->add($mug, 1);

        Assert::same(3, $this->cart->count());
        Assert::same(1, count($this->cart->lines()));
        Assert::same(3 * 5900, $this->cart->itemsTotal());
        Assert::same(3, $this->session['cart']['items'][Cart::key($mug, null)]['qty'], 'the cart is kept in the session');
    }

    public function testDoesNotSellMoreThanStock(): void
    {
        $vase = $this->productId('line-vase'); // 3 pcs
        Assert::same(3, $this->cart->add($vase, 10), 'adds only what is in stock');
        Assert::throws(DomainException::class, fn () => $this->cart->add($vase, 1), 'All available pieces');
    }

    public function testVariantIsRequiredAndValidated(): void
    {
        $shirt = $this->productId('linen-shirt');
        Assert::throws(DomainException::class, fn () => $this->cart->add($shirt, 1), 'size');
        Assert::throws(DomainException::class, fn () => $this->cart->add($shirt, 1, 'XXL'), 'size');

        $this->cart->add($shirt, 1, 'M');
        $this->cart->add($shirt, 1, 'L');
        Assert::same(2, count($this->cart->lines()), 'different sizes are separate lines');
    }

    public function testRejectsUnavailableAndHiddenProducts(): void
    {
        Assert::throws(DomainException::class, fn () => $this->cart->add($this->productId('dinner-plate-26-cm'), 1), 'out of stock');
        Assert::throws(DomainException::class, fn () => $this->cart->add($this->productId('winter-mug-discontinued'), 1), 'no longer in the shop');
    }

    public function testPricesComeFromDatabaseNotSession(): void
    {
        $mug = $this->productId('morning-mug-350-ml');
        $this->cart->add($mug, 2);
        $this->db->query('UPDATE products SET price = 4900 WHERE id = ?', [$mug]);

        Assert::same(9800, $this->cart->itemsTotal(), 'a new price from the admin applies at once');
    }

    public function testHiddenProductDropsOutOfCart(): void
    {
        $mug = $this->productId('morning-mug-350-ml');
        $this->cart->add($mug, 1);
        $this->db->query('UPDATE products SET active = 0 WHERE id = ?', [$mug]);

        Assert::same([], $this->cart->lines());
        Assert::same(0, $this->cart->count());
    }

    public function testUpdateCapsAtStockAndZeroRemoves(): void
    {
        $jug = $this->productId('milk-jug'); // 5 pcs
        $this->cart->add($jug, 1);
        $key = Cart::key($jug, null);

        Assert::same(5, $this->cart->update($key, 50));
        Assert::same(0, $this->cart->update($key, 0));
        Assert::same(0, $this->cart->count());
        Assert::throws(DomainException::class, fn () => $this->cart->update($key, 1));
    }

    public function testStockLimitCountsAllVariants(): void
    {
        $apron = $this->productId('linen-apron'); // 10 pcs, two sizes
        $this->cart->add($apron, 7, 'S/M');
        Assert::same(3, $this->cart->add($apron, 5, 'L/XL'));
        Assert::same(3, $this->cart->update(Cart::key($apron, 'L/XL'), 9));
    }
}
