<?php
/**
 * @var array $product row from ProductRepository (price in grosze, variants as an array)
 */
$url = '/product/' . $product['slug'];
?>
<article class="product-card<?= !$product['available'] ? ' product-card--unavailable' : '' ?>">
    <a class="product-card__link" href="<?= e($url) ?>">
        <div class="product-card__media">
            <img class="product-card__image" src="/img/product/<?= $product['id'] ?>.svg" alt="" width="400" height="400" loading="lazy">
            <?php if ($product['discount'] > 0): ?>
                <span class="badge badge--promo product-card__badge">−<?= $product['discount'] ?>%</span>
            <?php elseif (!$product['available']): ?>
                <span class="badge badge--muted product-card__badge product-card__badge--always">Sold out</span>
            <?php endif ?>
        </div>
        <h3 class="product-card__name"><?= e($product['name']) ?></h3>
    </a>
    <div class="product-card__footer">
        <?= $this->partial('shop/_price', ['product' => $product]) ?>
        <?php if ($product['available'] && !$product['variants']): ?>
            <form class="product-card__form js-add-to-cart" action="/cart/add" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <input type="hidden" name="qty" value="1">
                <button class="button button--small button--primary" type="submit">Add to cart</button>
            </form>
        <?php elseif ($product['available']): ?>
            <a class="button button--small button--ghost" href="<?= e($url) ?>">Choose size</a>
        <?php endif ?>
    </div>
</article>
