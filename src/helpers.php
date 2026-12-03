<?php

declare(strict_types=1);

use CraftShop\App\Csrf;
use CraftShop\App\Money;

// Small functions used in the PHP views.

/** Safe output in HTML. Every variable printed in a view goes through e(). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Amount in grosze as text, e.g. 12999 -> "129.99 zł". */
function money(int $grosze): string
{
    return Money::format($grosze);
}

/** Shop URL with optional query parameters (empty values are skipped). */
function url(string $path, array $query = []): string
{
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '' && $v !== false);
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** Static file URL with a version, so the browser fetches new CSS/JS after a change. */
function asset(string $path): string
{
    $file = ROOT . '/public/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : 0;
    return '/assets/' . $path . '?v=' . $version;
}

/** One-time message saved by a controller before a redirect. Reading it removes it. */
function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Readable URL part: "Morning Mug 350 ml" -> "morning-mug-350-ml". Polish letters are transliterated. */
function slugify(string $text): string
{
    $map = ['ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z', '×' => 'x'];
    $text = strtr(mb_strtolower($text), $map);
    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/** "1 product", "3 products" */
function plural(int $n, string $one, string $many): string
{
    return $n . ' ' . ($n === 1 ? $one : $many);
}
