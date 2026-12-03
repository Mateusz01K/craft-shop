<?php

declare(strict_types=1);

namespace CraftShop\App;

/**
 * Amounts are stored in grosze (int), so there are no float rounding errors.
 */
final class Money
{
    public static function format(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        return $sign . number_format(abs($amount) / 100, 2, '.', ',') . ' zł';
    }

    /** Form input ("129.99", "129,9", "1 299 zł") to grosze (1/100 zł). Null when it is not an amount. */
    public static function parse(string $input): ?int
    {
        $value = str_replace([' ', "\u{00A0}", 'zł', 'zl', 'pln'], '', mb_strtolower(trim($input)));
        $value = str_replace(',', '.', $value);
        if (!preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $value, $m)) {
            return null;
        }
        $fraction = str_pad($m[2] ?? '', 2, '0');
        return (int) $m[1] * 100 + (int) $fraction;
    }

    /** Value for an edit field, e.g. 12990 -> "129.90". */
    public static function toInput(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
