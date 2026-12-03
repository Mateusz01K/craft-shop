<?php

declare(strict_types=1);

namespace CraftShop\Shop;

use CraftShop\App\Database;

/**
 * Shop look settings from the theme editor in the admin panel. They become CSS variables
 * (:root { --color-primary: ... }), so the SASS styles do not need recompiling for each shop.
 */
final class ThemeSettings
{
    public const DEFAULTS = [
        'shop_name' => 'Clay & Linen',
        'tagline' => 'ceramics and linen from small workshops',
        'primary' => '#2f5d50',
        'accent' => '#c8682c',
        'background' => '#faf7f2',
        'font' => 'system',
        'radius' => 10,
        'columns' => 3,
        'hero_title' => 'Things made slowly',
        'hero_text' => 'Mugs, bowls and linen from local makers. We ship within 48 hours, and delivery is free over 200 zł.',
        'show_badges' => true,
    ];

    public const FONTS = [
        'system' => ['label' => 'Sans-serif (system)', 'stack' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
        'serif' => ['label' => 'Serif', 'stack' => 'Georgia, Cambria, "Times New Roman", serif'],
        'humanist' => ['label' => 'Humanist', 'stack' => '"Trebuchet MS", "Gill Sans", "Segoe UI", sans-serif'],
        'mono' => ['label' => 'Monospace', 'stack' => '"Cascadia Code", Consolas, "Courier New", monospace'],
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $saved = $this->db->value("SELECT value FROM settings WHERE key = 'theme'");
        $saved = $saved ? json_decode((string) $saved, true) : [];
        return array_merge(self::DEFAULTS, array_intersect_key(is_array($saved) ? $saved : [], self::DEFAULTS));
    }

    /** @param array<string, mixed> $theme result of validate() */
    public function save(array $theme): void
    {
        $this->db->query(
            "INSERT INTO settings (key, value) VALUES ('theme', :value)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value",
            ['value' => json_encode($theme, JSON_UNESCAPED_UNICODE)]
        );
    }

    /**
     * @param array<string, mixed> $input theme editor form data
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function validate(array $input): array
    {
        $theme = self::DEFAULTS;
        $errors = [];

        foreach (['primary', 'accent', 'background'] as $key) {
            $value = strtolower(trim((string) ($input[$key] ?? '')));
            if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
                $theme[$key] = $value;
            } else {
                $errors[$key] = 'Colour in the #rrggbb format.';
            }
        }

        foreach (['shop_name' => [2, 40], 'tagline' => [0, 80], 'hero_title' => [2, 80], 'hero_text' => [0, 240]] as $key => [$min, $max]) {
            $value = trim(preg_replace('/\s+/', ' ', (string) ($input[$key] ?? '')));
            $length = mb_strlen($value);
            if ($length < $min || $length > $max) {
                $errors[$key] = $min > 0 ? "From $min to $max characters." : "At most $max characters.";
            } else {
                $theme[$key] = $value;
            }
        }

        $font = (string) ($input['font'] ?? '');
        if (isset(self::FONTS[$font])) {
            $theme['font'] = $font;
        } else {
            $errors['font'] = 'Choose a font from the list.';
        }

        $radius = filter_var($input['radius'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 24]]);
        if ($radius === false) {
            $errors['radius'] = 'Corner radius from 0 to 24 px.';
        } else {
            $theme['radius'] = $radius;
        }

        $columns = filter_var($input['columns'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2, 'max_range' => 4]]);
        if ($columns === false) {
            $errors['columns'] = 'From 2 to 4 columns.';
        } else {
            $theme['columns'] = $columns;
        }

        $theme['show_badges'] = !empty($input['show_badges']) && $input['show_badges'] !== '0';

        return [$theme, $errors];
    }

    /** CSS variables for the theme. Button text colour is picked from the colour's lightness (WCAG contrast). */
    public static function cssVariables(array $theme): string
    {
        $vars = [
            '--color-primary' => $theme['primary'],
            '--color-on-primary' => self::readableTextOn($theme['primary']),
            '--color-accent' => $theme['accent'],
            '--color-on-accent' => self::readableTextOn($theme['accent']),
            '--color-bg' => $theme['background'],
            '--font-body' => self::FONTS[$theme['font']]['stack'] ?? self::FONTS['system']['stack'],
            '--radius' => (int) $theme['radius'] . 'px',
            '--grid-columns' => (string) (int) $theme['columns'],
            '--badge-display' => $theme['show_badges'] ? 'inline-flex' : 'none',
        ];
        $css = '';
        foreach ($vars as $name => $value) {
            $css .= $name . ':' . $value . ';';
        }
        return ':root{' . $css . '}';
    }

    /** White or near-black text, whichever has better contrast with the background. */
    public static function readableTextOn(string $hex): string
    {
        $luminance = self::luminance($hex);
        $contrastWhite = 1.05 / ($luminance + 0.05);
        $contrastDark = ($luminance + 0.05) / (self::luminance('#1d1d1b') + 0.05);
        return $contrastWhite >= $contrastDark ? '#ffffff' : '#1d1d1b';
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(
            static function (string $part): float {
                $c = hexdec($part) / 255;
                return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            },
            str_split(ltrim($hex, '#'), 2)
        );
        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
