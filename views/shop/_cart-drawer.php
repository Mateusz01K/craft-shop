<?php
/**
 * Slide-out cart drawer.
 *
 * @var list<array> $lines
 * @var int         $itemsTotal
 * @var int         $missingForFree
 */
?>
<?php if (!$lines): ?>
    <p class="cart-drawer__empty">Your cart is empty.</p>
<?php else: ?>
    <?= $this->partial('shop/_free-shipping', ['itemsTotal' => $itemsTotal, 'missingForFree' => $missingForFree]) ?>
    <ul class="mini-cart">
        <?php foreach ($lines as $line): ?>
            <li class="mini-cart__item">
                <img class="mini-cart__image" src="/img/product/<?= $line['product']['id'] ?>.svg" alt="" width="56" height="56">
                <div class="mini-cart__info">
                    <a class="mini-cart__name" href="/product/<?= e($line['product']['slug']) ?>"><?= e($line['product']['name']) ?></a>
                    <?php if ($line['variant']): ?>
                        <span class="mini-cart__variant">Size: <?= e($line['variant']) ?></span>
                    <?php endif ?>
                    <?= $this->partial('shop/_qty-form', ['line' => $line, 'context' => 'drawer']) ?>
                </div>
                <span class="mini-cart__total"><?= money($line['total']) ?></span>
            </li>
        <?php endforeach ?>
    </ul>
    <footer class="cart-drawer__footer">
        <p class="cart-drawer__sum">Total <strong><?= money($itemsTotal) ?></strong></p>
        <a class="button button--primary button--block" href="/checkout">Checkout</a>
        <a class="button button--ghost button--block" href="/cart">View cart</a>
    </footer>
<?php endif ?>
