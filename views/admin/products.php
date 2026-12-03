<?php
/**
 * Product list with price and stock editing in the table (click a value, Enter saves, Esc cancels).
 *
 * @var list<array> $products
 * @var list<array> $categories
 * @var array       $filters ['q', 'category']
 */
use CraftShop\App\Money;
?>
<div class="toolbar">
    <form class="toolbar__filters" action="/admin/products" method="get">
        <label class="visually-hidden" for="admin-q">Search</label>
        <input class="field__input field__input--small" id="admin-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search products">
        <label class="visually-hidden" for="admin-category">Category</label>
        <select class="field__input field__input--small" id="admin-category" name="category" onchange="this.form.submit()">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= e($category['slug']) ?>" <?= $filters['category'] === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
            <?php endforeach ?>
        </select>
        <button class="button button--small button--ghost" type="submit">Filter</button>
    </form>
    <a class="button button--primary" href="/admin/products/new">+ New product</a>
</div>

<p class="hint-text">Click a price or stock value to change it without opening the product.</p>

<table class="data-table data-table--products">
    <thead>
        <tr>
            <th class="data-table__head" scope="col">Product</th>
            <th class="data-table__head" scope="col">Category</th>
            <th class="data-table__head data-table__head--right" scope="col">Price</th>
            <th class="data-table__head data-table__head--right" scope="col">Stock</th>
            <th class="data-table__head" scope="col">In the shop</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $product): ?>
            <?php $quickUrl = '/admin/products/' . $product['id'] . '/field'; ?>
            <tr class="data-table__row<?= $product['active'] ? '' : ' data-table__row--muted' ?>">
                <td class="data-table__cell data-table__cell--product">
                    <img class="data-table__thumb" src="/img/product/<?= $product['id'] ?>.svg" alt="" width="40" height="40">
                    <a href="/admin/products/<?= $product['id'] ?>"><?= e($product['name']) ?></a>
                    <?php if ($product['variants']): ?>
                        <span class="data-table__meta"><?= e(implode(' / ', $product['variants'])) ?></span>
                    <?php endif ?>
                </td>
                <td class="data-table__cell"><?= e($product['category_name']) ?></td>
                <td class="data-table__cell data-table__cell--right">
                    <span class="inline-edit js-inline-edit" data-url="<?= e($quickUrl) ?>" data-field="price"
                        data-raw="<?= Money::toInput($product['price']) ?>" data-label="Price of <?= e($product['name']) ?>">
                        <button class="inline-edit__value" type="button"><?= money($product['price']) ?></button>
                    </span>
                    <?php if ($product['old_price']): ?>
                        <s class="data-table__meta"><?= money($product['old_price']) ?></s>
                    <?php endif ?>
                </td>
                <td class="data-table__cell data-table__cell--right">
                    <span class="inline-edit js-inline-edit<?= $product['stock'] < 5 ? ' inline-edit--warning' : '' ?>" data-url="<?= e($quickUrl) ?>"
                        data-field="stock" data-raw="<?= $product['stock'] ?>" data-label="Stock of <?= e($product['name']) ?>">
                        <button class="inline-edit__value" type="button"><?= $product['stock'] ?></button>
                    </span>
                </td>
                <td class="data-table__cell">
                    <label class="switch">
                        <input class="switch__input js-toggle-active" type="checkbox" data-url="<?= e($quickUrl) ?>" <?= $product['active'] ? 'checked' : '' ?>>
                        <span class="switch__track" aria-hidden="true"></span>
                        <span class="switch__label"><?= $product['active'] ? 'Visible' : 'Hidden' ?></span>
                    </label>
                </td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
