<?php
/**
 * Adding and editing a product.
 *
 * @var ?array      $product    null for a new product
 * @var array       $old        field values
 * @var array       $errors
 * @var list<array> $categories
 */
$action = $product ? '/admin/products/' . $product['id'] : '/admin/products/new';
$field = fn (string $name, string $label, array $extra = []) => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'old' => $old, 'errors' => $errors] + $extra);
$hue = (int) ($old['hue'] ?? 30);
?>
<form class="product-form" action="<?= e($action) ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <div class="product-form__main panel">
        <?= $field('name', 'Name', ['attrs' => ['required' => true, 'maxlength' => '80']]) ?>

        <div class="field<?= isset($errors['category_id']) ? ' field--error' : '' ?>">
            <label class="field__label" for="f-category_id">Category</label>
            <select class="field__input" id="f-category_id" name="category_id">
                <option value="">Choose…</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($old['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach ?>
            </select>
            <?php if (isset($errors['category_id'])): ?>
                <p class="field__error"><?= e($errors['category_id']) ?></p>
            <?php endif ?>
        </div>

        <?= $field('description', 'Description', ['type' => 'textarea', 'attrs' => ['rows' => '5']]) ?>

        <div class="product-form__row">
            <?= $field('price', 'Price (zł)', ['attrs' => ['inputmode' => 'decimal', 'placeholder' => '49.90']]) ?>
            <?= $field('old_price', 'Price before the sale', ['hint' => 'Leave empty if there is no sale.', 'attrs' => ['inputmode' => 'decimal']]) ?>
            <?= $field('stock', 'Stock (pcs)', ['type' => 'number', 'attrs' => ['min' => '0']]) ?>
        </div>

        <?= $field('variants', 'Variants (sizes)', ['hint' => 'Comma separated, e.g. S, M, L. Empty = no variants.']) ?>
    </div>

    <aside class="product-form__side panel">
        <div class="product-form__preview js-hue-preview" style="--hue: <?= $hue ?>" aria-hidden="true"></div>
        <?= $field('hue', 'Picture colour (hue)', ['type' => 'range', 'attrs' => ['min' => '0', 'max' => '360', 'class' => 'js-hue']]) ?>

        <label class="checkbox">
            <input class="checkbox__input" type="checkbox" name="active" value="1" <?= !empty($old['active']) ? 'checked' : '' ?>>
            <span class="checkbox__label">Visible in the shop</span>
        </label>

        <button class="button button--primary button--block" type="submit"><?= $product ? 'Save changes' : 'Add product' ?></button>
        <?php if ($product && $product['active']): ?>
            <a class="button button--ghost button--block" href="/product/<?= e($product['slug']) ?>" target="_blank" rel="noopener">View in the shop ↗</a>
        <?php endif ?>
        <a class="product-form__back" href="/admin/products">← Product list</a>
    </aside>
</form>
