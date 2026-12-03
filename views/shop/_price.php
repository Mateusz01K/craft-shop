<?php /** @var array $product */ ?>
<p class="price<?= $product['old_price'] ? ' price--promo' : '' ?>">
    <span class="price__current"><?= money($product['price']) ?></span>
    <?php if ($product['old_price']): ?>
        <s class="price__old"><span class="visually-hidden">Price before the sale:</span> <?= money($product['old_price']) ?></s>
    <?php endif ?>
</p>
