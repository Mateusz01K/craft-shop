<?php

declare(strict_types=1);

use CraftShop\App\App;
use CraftShop\App\Csrf;
use CraftShop\App\Request;
use CraftShop\App\Response;
use CraftShop\Shop\ThemeSettings;

require_once __DIR__ . '/TestCase.php';

/** Full request tests: router → controller → view, with no HTTP server. */
final class AppTest extends DatabaseCase
{
    private function request(string $method, string $path, array $data = [], bool $ajax = false, bool $withToken = true): Response
    {
        $query = [];
        if ($method === 'GET') {
            parse_str((string) parse_url($path, PHP_URL_QUERY), $query);
            $_GET = $query;
        }
        if ($method === 'POST' && $withToken) {
            $data['_csrf'] = Csrf::token();
        }
        $headers = $ajax ? ['x-requested-with' => 'XMLHttpRequest'] : [];
        $config = ['debug' => false, 'admin_password' => 'secret', 'base_url' => 'http://localhost'];
        $app = new App($config, $this->db, require ROOT . '/src/routes.php', $_SESSION);

        return $app->handle(new Request($method, (string) parse_url($path, PHP_URL_PATH), $query, $data, $headers));
    }

    public function testHomePageListsProducts(): void
    {
        $response = $this->request('GET', '/');
        Assert::same(200, $response->status);
        Assert::contains('Morning Mug 350 ml', $response->body);
        Assert::contains('<style id="theme-vars">:root{--color-primary:#2f5d50;', $response->body);
        Assert::true(!str_contains($response->body, 'Winter Mug'), 'a hidden product is not shown');
    }

    public function testAjaxFiltersReturnOnlyTheGrid(): void
    {
        $response = $this->request('GET', '/category/ceramics?on_sale=1', [], true);
        $data = json_decode($response->body, true);
        Assert::same(2, $data['count']);
        Assert::contains('product-grid', $data['html']);
        Assert::true(!str_contains($data['html'], '<html'), 'no page layout');
    }

    public function testUnknownPagesGive404And405(): void
    {
        Assert::same(404, $this->request('GET', '/product/no-such-thing')->status);
        Assert::same(404, $this->request('GET', '/category/furniture')->status);
        Assert::same(405, $this->request('GET', '/cart/add')->status);
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $response = $this->request('POST', '/cart/add', ['product_id' => '1', 'qty' => '1'], true, false);
        Assert::same(419, $response->status);
        $cart = json_decode($this->request('GET', '/cart/drawer', [], true)->body, true);
        Assert::same(0, $cart['count'], 'nothing went into the cart');
    }

    public function testAddToCartViaAjaxReturnsRenderedFragments(): void
    {
        $response = $this->request('POST', '/cart/add', ['product_id' => (string) $this->productId('morning-mug-350-ml'), 'qty' => '2'], true);
        $data = json_decode($response->body, true);

        Assert::same(200, $response->status);
        Assert::same(2, $data['count']);
        Assert::contains('118.00 zł', $data['drawer']);
        Assert::contains('more for free delivery', $data['page']);
    }

    public function testAddToCartWithoutJsRedirectsWithMessage(): void
    {
        $response = $this->request('POST', '/cart/add', ['product_id' => (string) $this->productId('linen-shirt'), 'qty' => '1']);
        Assert::same(303, $response->status);
        Assert::same('Choose a size.', $_SESSION['flash']['text']);
    }

    public function testCheckoutWithErrorsKeepsTypedValues(): void
    {
        $this->request('POST', '/cart/add', ['product_id' => (string) $this->productId('morning-mug-350-ml'), 'qty' => '1'], true);
        $response = $this->request('POST', '/checkout', ['customer_name' => 'Ola <b>Nowak</b>', 'email' => 'bad-address']);

        Assert::same(422, $response->status);
        Assert::contains('value="Ola &lt;b&gt;Nowak&lt;/b&gt;"', $response->body, 'the value comes back into the field, safely escaped');
        Assert::contains('This email address does not look right.', $response->body);
    }

    public function testFullCheckout(): void
    {
        $this->request('POST', '/cart/add', ['product_id' => (string) $this->productId('porridge-bowl'), 'qty' => '1'], true);
        $response = $this->request('POST', '/checkout', [
            'customer_name' => 'Ola Nowak', 'email' => 'ola@example.com', 'phone' => '600100200',
            'street' => 'Lipowa 1', 'postal_code' => '00-001', 'city' => 'Warsaw',
            'shipping_method' => 'parcel_locker', 'payment_method' => 'bank_transfer', 'terms' => '1',
        ]);
        Assert::same(303, $response->status);
        $location = $response->headers['Location'];

        $thanks = $this->request('GET', $location);
        Assert::same(200, $thanks->status);
        Assert::contains('Thank you, Ola!', $thanks->body);
        Assert::contains('81.99 zł', $thanks->body, '69 zł + 12.99 zł parcel locker');

        $_SESSION['last_order'] = null;
        Assert::same(404, $this->request('GET', $location)->status, "a stranger cannot see someone else's order");
    }

    public function testAdminRequiresLogin(): void
    {
        $response = $this->request('GET', '/admin/products');
        Assert::same(303, $response->status);
        Assert::same('/admin/login', $response->headers['Location']);

        $ajax = $this->request('POST', '/admin/products/1/field', ['field' => 'price', 'value' => '1'], true);
        Assert::same(401, $ajax->status);
    }

    public function testAdminQuickUpdateValidatesAndSaves(): void
    {
        $_SESSION['admin'] = true;
        $vase = $this->productId('line-vase'); // 149 zł, 179 zł before the sale

        $bad = $this->request('POST', "/admin/products/$vase/field", ['field' => 'price', 'value' => '199'], true);
        Assert::same(422, $bad->status);
        Assert::contains('lower than the price before the sale', $bad->body);

        $ok = json_decode($this->request('POST', "/admin/products/$vase/field", ['field' => 'price', 'value' => '139,5'], true)->body, true);
        Assert::same('139.50 zł', $ok['display']);
        Assert::same('139.50', $ok['raw']);
        Assert::same(13950, (int) $this->db->value('SELECT price FROM products WHERE id = ?', [$vase]));

        $hack = $this->request('POST', "/admin/products/$vase/field", ['field' => 'name', 'value' => 'x'], true);
        Assert::same(422, $hack->status, 'only price, stock and visibility');
    }

    public function testThemePreviewReturnsCssWithoutSaving(): void
    {
        $_SESSION['admin'] = true;
        $defaults = ThemeSettings::DEFAULTS;
        $defaults['show_badges'] = $defaults['show_badges'] ? '1' : '0';
        $data = json_decode($this->request('POST', '/admin/theme/preview', ['primary' => '#f5d76e', 'columns' => '4'] + array_map('strval', $defaults), true)->body, true);

        Assert::contains('--color-primary:#f5d76e;', $data['css']);
        Assert::contains('--color-on-primary:#1d1d1b;', $data['css'], 'a light colour gets dark text');
        Assert::same(0, (int) $this->db->value('SELECT COUNT(*) FROM settings'), 'the preview saves nothing');
    }
}
