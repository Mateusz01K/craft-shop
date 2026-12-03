<?php

declare(strict_types=1);

use CraftShop\App\Money;
use CraftShop\App\Router;

final class BasicsTest
{
    public function testMoneyFormat(): void
    {
        Assert::same('59.00 zł', Money::format(5900));
        Assert::same('1,249.90 zł', Money::format(124990));
        Assert::same('0.05 zł', Money::format(5));
        Assert::same('-12.30 zł', Money::format(-1230));
        Assert::same('129.90', Money::toInput(12990));
    }

    public function testMoneyParse(): void
    {
        Assert::same(12999, Money::parse('129,99'), 'Polish decimal comma');
        Assert::same(12990, Money::parse('129.9'));
        Assert::same(129900, Money::parse('1 299 zł'));
        Assert::same(1999, Money::parse('19.99'), 'no float rounding error');
        Assert::same(null, Money::parse('abc'));
        Assert::same(null, Money::parse('12,345'));
        Assert::same(null, Money::parse('-5'));
    }

    public function testSlugifyAndPlural(): void
    {
        Assert::same('morning-mug-350-ml', slugify('Morning Mug 350 ml'));
        Assert::same('linen-tablecloth-140x180', slugify('Linen Tablecloth 140×180'));
        Assert::same('zolta-lodz', slugify('Żółta łódź'), 'Polish letters are transliterated');
        Assert::same('1 product', plural(1, 'product', 'products'));
        Assert::same('0 products', plural(0, 'product', 'products'));
        Assert::same('12 products', plural(12, 'product', 'products'));
    }

    public function testEscapingInViews(): void
    {
        Assert::same('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        Assert::same('/?sort=price-asc&amp;q=mug', e(url('/', ['sort' => 'price-asc', 'q' => 'mug', 'empty' => ''])));
    }

    public function testRouterMatchesParams(): void
    {
        $router = new Router();
        $router->get('/product/{slug}', ['X', 'product']);
        $router->get('/img/product/{id}.svg', ['X', 'image']);
        $router->post('/cart/add', ['X', 'add']);

        Assert::same(['slug' => 'mug'], $router->match('GET', '/product/mug')['params']);
        Assert::same(['slug' => 'mug'], $router->match('GET', '/product/mug/')['params'], 'trailing slash');
        Assert::same(['id' => '12'], $router->match('GET', '/img/product/12.svg')['params']);
        Assert::same(null, $router->match('GET', '/img/product/12xsvg'), 'a dot in the pattern is a literal dot');
        Assert::same('image', $router->match('HEAD', '/img/product/1.svg')['handler'][1]);
        Assert::same(null, $router->match('GET', '/cart/add'));
        Assert::true($router->hasPath('/cart/add'), 'the path exists for POST, so 405 instead of 404');
    }
}
