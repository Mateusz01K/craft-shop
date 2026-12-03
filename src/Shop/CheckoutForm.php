<?php

declare(strict_types=1);

namespace CraftShop\Shop;

/**
 * Checkout form validation. Returns clean data and errors keyed by field,
 * so the view can show each error under the right input.
 */
final class CheckoutForm
{
    /**
     * @param array<string, mixed> $input
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    public static function validate(array $input): array
    {
        $get = static fn (string $key): string => trim((string) ($input[$key] ?? ''));

        $data = [
            'customer_name' => preg_replace('/\s+/', ' ', $get('customer_name')),
            'email' => mb_strtolower($get('email')),
            'phone' => preg_replace('/[\s-]/', '', $get('phone')),
            'street' => $get('street'),
            'postal_code' => $get('postal_code'),
            'city' => $get('city'),
            'notes' => mb_substr($get('notes'), 0, 500),
            'shipping_method' => $get('shipping_method'),
            'payment_method' => $get('payment_method'),
        ];
        $errors = [];

        if (mb_strlen($data['customer_name']) < 3) {
            $errors['customer_name'] = 'Enter your full name.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'This email address does not look right.';
        }
        if (!preg_match('/^(\+48)?\d{9}$/', $data['phone'])) {
            $errors['phone'] = 'Enter a 9-digit phone number.';
        }

        $method = Shipping::METHODS[$data['shipping_method']] ?? null;
        if ($method === null) {
            $errors['shipping_method'] = 'Choose a delivery method.';
        }
        if (!isset(Shipping::PAYMENTS[$data['payment_method']])) {
            $errors['payment_method'] = 'Choose a payment method.';
        } elseif ($method && !Shipping::allows($data['shipping_method'], $data['payment_method'])) {
            $errors['payment_method'] = 'Cash on delivery works only with the courier or pickup.';
        }

        if ($method === null || $method['address']) {
            if (mb_strlen($data['street']) < 3) {
                $errors['street'] = 'Enter the street and number.';
            }
            if (!preg_match('/^\d{2}-\d{3}$/', $data['postal_code'])) {
                $errors['postal_code'] = 'Postal code in the 00-000 format.';
            }
            if (mb_strlen($data['city']) < 2) {
                $errors['city'] = 'Enter the city.';
            }
        } else {
            $data['street'] = $data['postal_code'] = $data['city'] = '';
        }

        if (empty($input['terms'])) {
            $errors['terms'] = 'Accept the terms to place the order.';
        }

        return [$data, $errors];
    }
}
