<?php

declare(strict_types=1);

use CraftShop\Shop\ProductFeed;
use CraftShop\Shop\ProductRepository;
use CraftShop\Shop\ThemeSettings;

require_once __DIR__ . '/TestCase.php';

final class ThemeAndFeedTest extends DatabaseCase
{
    public function testThemeValidationCleansInput(): void
    {
        [$theme, $errors] = ThemeSettings::validate([
            'shop_name' => '  My   Workshop ',
            'tagline' => '',
            'primary' => '#AA3300',
            'accent' => '#c8682c',
            'background' => '#ffffff',
            'font' => 'serif',
            'radius' => '0',
            'columns' => '4',
            'hero_title' => 'Welcome',
            'hero_text' => '',
            'show_badges' => '0',
        ]);
        Assert::same([], $errors);
        Assert::same('My Workshop', $theme['shop_name']);
        Assert::same('#aa3300', $theme['primary']);
        Assert::same(0, $theme['radius']);
        Assert::same(false, $theme['show_badges']);
    }

    public function testThemeRejectsValuesThatCouldBreakCss(): void
    {
        [$theme, $errors] = ThemeSettings::validate([
            'primary' => 'red;}</style><script>',
            'font' => 'Comic Sans',
            'radius' => '99',
            'columns' => '7',
        ] + ThemeSettings::DEFAULTS);
        Assert::same(['primary', 'font', 'radius', 'columns'], array_keys($errors));
        Assert::same(ThemeSettings::DEFAULTS['primary'], $theme['primary'], 'a bad colour never reaches the CSS');
    }

    public function testButtonTextColorHasEnoughContrast(): void
    {
        Assert::same('#ffffff', ThemeSettings::readableTextOn('#2f5d50'));
        Assert::same('#1d1d1b', ThemeSettings::readableTextOn('#f5d76e'));
        Assert::same('#1d1d1b', ThemeSettings::readableTextOn('#ffffff'));
    }

    public function testCssVariablesAndPersistence(): void
    {
        $settings = new ThemeSettings($this->db);
        [$theme] = ThemeSettings::validate(['columns' => '2', 'show_badges' => '1'] + ThemeSettings::DEFAULTS);
        $settings->save($theme);
        $settings->save($theme); // the second save overwrites instead of duplicating

        $css = ThemeSettings::cssVariables($settings->all());
        Assert::contains('--grid-columns:2;', $css);
        Assert::contains('--badge-display:inline-flex;', $css);
        Assert::contains('--color-on-primary:#ffffff;', $css);
        Assert::same(1, (int) $this->db->value('SELECT COUNT(*) FROM settings'));
    }

    public function testFeedIsValidXmlWithActiveProductsOnly(): void
    {
        $products = (new ProductRepository($this->db))->search(['include_inactive' => true]);
        $xml = simplexml_load_string(ProductFeed::xml($products, 'https://shop.test'));

        Assert::same(12, count($xml->offer), '13 products in the database, 1 hidden');
        $vase = $xml->xpath('//offer[name="Line Vase"]')[0];
        Assert::same('149.00', (string) $vase['price']);
        Assert::same('179.00', (string) $vase->old_price);
        Assert::same('https://shop.test/product/line-vase', (string) $vase->url);
        Assert::same('0', (string) $xml->xpath('//offer[name="Dinner Plate 26 cm"]')[0]['avail']);
    }

    public function testProductSearchFilters(): void
    {
        $repo = new ProductRepository($this->db);
        Assert::same(4, count($repo->search(['category' => 'linen'])));
        Assert::same(3, count($repo->search(['promo' => true])));
        Assert::same(11, count($repo->search(['available' => true])));

        $prices = array_column($repo->search(['sort' => 'price-asc']), 'price');
        $sorted = $prices;
        sort($sorted);
        Assert::same($sorted, $prices);

        $names = array_column($repo->search(['q' => 'mug']), 'name');
        Assert::true(in_array('Morning Mug 350 ml', $names, true), 'finds by name');
        Assert::true(in_array('Cork Coasters (4 pcs)', $names, true), 'finds by description');
        Assert::true(!in_array('Winter Mug (discontinued)', $names, true), 'the discontinued mug stays hidden');
    }
}
