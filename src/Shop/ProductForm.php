<?php

declare(strict_types=1);

namespace CraftShop\Shop;

use CraftShop\App\Money;

/** Validation of the product form in the admin panel. */
final class ProductForm
{
    /**
     * @param array<string, mixed> $input
     * @param list<int> $categoryIds
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function validate(array $input, array $categoryIds): array
    {
        $errors = [];
        $name = trim(preg_replace('/\s+/', ' ', (string) ($input['name'] ?? '')));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 80) {
            $errors['name'] = 'Name from 3 to 80 characters.';
        }

        $categoryId = (int) ($input['category_id'] ?? 0);
        if (!in_array($categoryId, $categoryIds, true)) {
            $errors['category_id'] = 'Choose a category.';
        }

        $price = Money::parse((string) ($input['price'] ?? ''));
        if ($price === null || $price === 0) {
            $errors['price'] = 'Enter a price, e.g. 49.90.';
        }

        $oldPrice = null;
        if (trim((string) ($input['old_price'] ?? '')) !== '') {
            $oldPrice = Money::parse((string) $input['old_price']);
            if ($oldPrice === null || ($price !== null && $oldPrice <= $price)) {
                $errors['old_price'] = 'The price before the sale must be higher than the current price.';
            }
        }

        $stock = filter_var($input['stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99999]]);
        if ($stock === false) {
            $errors['stock'] = 'Stock must be a whole number from 0.';
        }

        $hue = filter_var($input['hue'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 360]]);
        if ($hue === false) {
            $errors['hue'] = 'Hue from 0 to 360.';
        }

        // Variants separated by commas: "S, M, L"
        $variants = array_values(array_unique(array_filter(
            array_map('trim', explode(',', (string) ($input['variants'] ?? ''))),
            static fn (string $v) => $v !== ''
        )));
        if (count($variants) === 1) {
            $errors['variants'] = 'Enter at least two variants or leave it empty.';
        }

        $data = [
            'name' => $name,
            'category_id' => $categoryId,
            'description' => trim((string) ($input['description'] ?? '')),
            'price' => $price ?? 0,
            'old_price' => $oldPrice,
            'stock' => $stock === false ? 0 : $stock,
            'variants' => $variants,
            'hue' => $hue === false ? 30 : $hue,
            'active' => !empty($input['active']),
        ];
        return [$data, $errors];
    }
}
