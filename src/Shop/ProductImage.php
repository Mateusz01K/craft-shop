<?php

declare(strict_types=1);

namespace CraftShop\Shop;

/**
 * Product photos are replaced by a simple SVG drawing in the product colour (the "hue" field in the panel).
 * This way the project needs no image files and no uploads.
 */
final class ProductImage
{
    public static function svg(array $product): string
    {
        $hue = (int) $product['hue'];
        $bg = "hsl($hue 35% 90%)";
        $main = "hsl($hue 38% 46%)";
        $dark = "hsl($hue 40% 30%)";
        $light = "hsl($hue 45% 78%)";

        $shape = match ($product['category_slug'] ?? '') {
            // A mug
            'ceramics' => <<<SVG
                <ellipse cx="200" cy="318" rx="118" ry="16" fill="$dark" opacity=".18"/>
                <path d="M110 130h170v150a40 40 0 0 1-40 40h-90a40 40 0 0 1-40-40z" fill="$main"/>
                <path d="M280 165h18a38 38 0 0 1 0 76h-18v-22h16a16 16 0 0 0 0-32h-16z" fill="$main"/>
                <ellipse cx="195" cy="130" rx="85" ry="14" fill="$dark"/>
                <path d="M128 175h20v110a22 22 0 0 1-20-22z" fill="$light" opacity=".55"/>
                SVG,
            // Folded fabric
            'linen' => <<<SVG
                <ellipse cx="200" cy="318" rx="130" ry="14" fill="$dark" opacity=".18"/>
                <rect x="80" y="210" width="240" height="100" rx="10" fill="$dark"/>
                <rect x="80" y="160" width="240" height="80" rx="10" fill="$main"/>
                <rect x="80" y="110" width="240" height="70" rx="10" fill="$light"/>
                <path d="M80 140h240M80 200h240M80 260h240" stroke="$bg" stroke-width="3" stroke-dasharray="6 8"/>
                SVG,
            // Something round: candle, coaster, dipper
            default => <<<SVG
                <ellipse cx="200" cy="318" rx="110" ry="14" fill="$dark" opacity=".18"/>
                <circle cx="200" cy="205" r="105" fill="$main"/>
                <circle cx="200" cy="205" r="72" fill="$light"/>
                <circle cx="200" cy="205" r="28" fill="$dark"/>
                SVG,
        };

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" role="img">
            <rect width="400" height="400" fill="$bg"/>
            $shape
            </svg>
            SVG;
    }
}
