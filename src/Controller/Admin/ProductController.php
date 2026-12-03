<?php

declare(strict_types=1);

namespace CraftShop\Controller\Admin;

use CraftShop\App\HttpException;
use CraftShop\App\Money;
use CraftShop\App\Response;
use CraftShop\Controller\Controller;
use CraftShop\Shop\ProductForm;

final class ProductController extends Controller
{
    public function index(): Response
    {
        $this->requireAdmin();
        $filters = [
            'q' => $this->request->query('q'),
            'category' => $this->request->query('category'),
        ];
        return $this->render('admin/products', [
            'title' => 'Products',
            'filters' => $filters,
            'categories' => $this->app->products->categories(),
            'products' => $this->app->products->search($filters + ['include_inactive' => true, 'sort' => 'newest']),
        ], 'admin');
    }

    /**
     * Inline edit in the table (jQuery): one field at a time. Returns the value already formatted for display.
     */
    public function quickUpdate(string $id): Response
    {
        $this->requireAdmin();
        $product = $this->app->products->find($this->intParam($id)) ?? throw HttpException::notFound('Product not found.');
        $field = (string) $this->request->input('field');
        $raw = (string) $this->request->input('value');

        $error = null;
        $value = null;
        switch ($field) {
            case 'price':
                $value = Money::parse($raw);
                if ($value === null || $value === 0) {
                    $error = 'Enter a price, e.g. 49.90.';
                } elseif ($product['old_price'] !== null && $value >= $product['old_price']) {
                    $error = 'The price must be lower than the price before the sale (' . Money::format($product['old_price']) . ').';
                }
                break;
            case 'stock':
                $value = ctype_digit($raw) && (int) $raw <= 99999 ? (int) $raw : null;
                $error = $value === null ? 'Stock must be a whole number from 0.' : null;
                break;
            case 'active':
                $value = $raw === '1' ? 1 : 0;
                break;
            default:
                $error = 'This field cannot be changed.';
        }

        if ($error !== null) {
            return Response::json(['ok' => false, 'error' => $error], 422);
        }
        $this->app->products->updateField($product['id'], $field, $value);
        return Response::json([
            'ok' => true,
            // Text for the table cell and the value for the edit field
            'display' => match ($field) {
                'price' => Money::format($value),
                'active' => $value ? 'Visible' : 'Hidden',
                default => (string) $value,
            },
            'raw' => $field === 'price' ? Money::toInput($value) : (string) $value,
        ]);
    }

    public function create(): Response
    {
        $this->requireAdmin();
        return $this->form(null, ['active' => true, 'hue' => random_int(0, 360), 'stock' => 0], []);
    }

    public function edit(string $id): Response
    {
        $this->requireAdmin();
        $product = $this->app->products->find($this->intParam($id)) ?? throw HttpException::notFound('Product not found.');
        $old = $product;
        $old['price'] = Money::toInput($product['price']);
        $old['old_price'] = $product['old_price'] ? Money::toInput($product['old_price']) : '';
        $old['variants'] = implode(', ', $product['variants']);
        return $this->form($product, $old, []);
    }

    public function store(): Response
    {
        $this->requireAdmin();
        return $this->save(null);
    }

    public function update(string $id): Response
    {
        $this->requireAdmin();
        $product = $this->app->products->find($this->intParam($id)) ?? throw HttpException::notFound('Product not found.');
        return $this->save($product);
    }

    private function save(?array $product): Response
    {
        $input = $this->request->allInput();
        [$data, $errors] = ProductForm::validate($input, array_map('intval', array_column($this->app->products->categories(), 'id')));
        if ($errors) {
            return $this->form($product, $input, $errors, 422);
        }
        $id = $this->app->products->save($product['id'] ?? null, $data);
        $this->flash('success', $product ? 'Changes saved.' : 'Product added.');
        return Response::redirect('/admin/products/' . $id);
    }

    private function form(?array $product, array $old, array $errors, int $status = 200): Response
    {
        return $this->render('admin/product-form', [
            'title' => $product ? 'Edit: ' . $product['name'] : 'New product',
            'product' => $product,
            'old' => $old,
            'errors' => $errors,
            'categories' => $this->app->products->categories(),
        ], 'admin', $status);
    }
}
