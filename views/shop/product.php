<?php
/**
 * @var array       $product
 * @var list<array> $related other in-stock products from the same category
 */
use CraftShop\App\Money;
use CraftShop\Shop\Shipping;

$stockClass = match (true) {
    $product['stock'] === 0 => 'product__stock--out',
    $product['stock'] < 5 => 'product__stock--low',
    default => '',
};
$stockText = match (true) {
    $product['stock'] === 0 => 'Out of stock',
    $product['stock'] < 5 => 'Last pieces: ' . $product['stock'],
    default => 'In stock, ships within 48 hours',
};
?>
<nav class="breadcrumbs" aria-label="Breadcrumbs">
    <ol class="breadcrumbs__list">
        <li class="breadcrumbs__item"><a class="breadcrumbs__link" href="/">Shop</a></li>
        <li class="breadcrumbs__item"><a class="breadcrumbs__link" href="/category/<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a></li>
        <li class="breadcrumbs__item" aria-current="page"><?= e($product['name']) ?></li>
    </ol>
</nav>

<article class="product">
    <div class="product__media">
        <img class="product__image" src="/img/product/<?= $product['id'] ?>.svg" alt="<?= e($product['name']) ?>" width="400" height="400">
        <?php if ($product['discount'] > 0): ?>
            <span class="badge badge--promo product__badge">−<?= $product['discount'] ?>%</span>
        <?php endif ?>
    </div>

    <div class="product__info">
        <p class="product__category"><?= e($product['category_name']) ?></p>
        <h1 class="product__name"><?= e($product['name']) ?></h1>
        <?= $this->partial('shop/_price', ['product' => $product]) ?>
        <p class="product__stock <?= $stockClass ?>"><?= e($stockText) ?></p>

        <form class="product__form js-add-to-cart" action="/cart/add" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

            <?php if ($product['variants']): ?>
                <fieldset class="variant-picker">
                    <legend class="variant-picker__legend">Size</legend>
                    <div class="variant-picker__options">
                        <?php foreach ($product['variants'] as $variant): ?>
                            <label class="variant-picker__option">
                                <input class="variant-picker__input" type="radio" name="variant" value="<?= e($variant) ?>" required>
                                <span class="variant-picker__label"><?= e($variant) ?></span>
                            </label>
                        <?php endforeach ?>
                    </div>
                </fieldset>
            <?php endif ?>

            <div class="product__actions">
                <div class="qty js-qty">
                    <button class="qty__button js-qty-step" type="button" data-step="-1" aria-label="Fewer">−</button>
                    <label class="visually-hidden" for="product-qty">Quantity</label>
                    <input class="qty__input" id="product-qty" type="number" name="qty" value="1" min="1" max="<?= max(1, $product['stock']) ?>">
                    <button class="qty__button js-qty-step" type="button" data-step="1" aria-label="More">+</button>
                </div>
                <button class="button button--primary button--large" type="submit" <?= $product['available'] ? '' : 'disabled' ?>>
                    Add to cart
                </button>
            </div>
        </form>

        <div class="product__description">
            <p><?= nl2br(e($product['description'])) ?></p>
        </div>

        <ul class="perks">
            <li class="perks__item">Free delivery over <?= Money::format(Shipping::FREE_FROM) ?></li>
            <li class="perks__item">Parcel locker, courier or pickup at the workshop</li>
            <li class="perks__item">14 days to return, no reason needed</li>
        </ul>
    </div>
</article>

<?php if ($related): ?>
    <section class="related">
        <h2 class="related__title">From the same category</h2>
        <?= $this->partial('shop/_product-grid', ['products' => $related, 'filters' => []]) ?>
    </section>
<?php endif ?>
