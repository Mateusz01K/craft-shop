<?php
/**
 * Cart page content. After every change (AJAX) the server renders this view again,
 * so only PHP calculates totals and jQuery never recalculates anything itself.
 *
 * @var list<array> $lines
 * @var int         $itemsTotal
 * @var int         $missingForFree
 */
?>
<?php if (!$lines): ?>
    <div class="empty-state">
        <p class="empty-state__text">Your cart is empty.</p>
        <a class="button button--primary" href="/">Back to the shop</a>
    </div>
<?php else: ?>
    <div class="cart">
        <table class="cart-table">
            <thead>
                <tr>
                    <th class="cart-table__head" scope="col">Product</th>
                    <th class="cart-table__head" scope="col">Price</th>
                    <th class="cart-table__head" scope="col">Quantity</th>
                    <th class="cart-table__head cart-table__head--right" scope="col">Total</th>
                    <th class="cart-table__head" scope="col"><span class="visually-hidden">Remove</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr class="cart-table__row">
                        <td class="cart-table__cell cart-table__cell--product">
                            <img class="cart-table__image" src="/img/product/<?= $line['product']['id'] ?>.svg" alt="" width="64" height="64">
                            <div>
                                <a class="cart-table__name" href="/product/<?= e($line['product']['slug']) ?>"><?= e($line['product']['name']) ?></a>
                                <?php if ($line['variant']): ?>
                                    <span class="cart-table__variant">Size: <?= e($line['variant']) ?></span>
                                <?php endif ?>
                            </div>
                        </td>
                        <td class="cart-table__cell" data-label="Price"><?= money($line['unit_price']) ?></td>
                        <td class="cart-table__cell" data-label="Quantity"><?= $this->partial('shop/_qty-form', ['line' => $line, 'context' => 'page']) ?></td>
                        <td class="cart-table__cell cart-table__cell--total" data-label="Total"><?= money($line['total']) ?></td>
                        <td class="cart-table__cell">
                            <form class="js-cart-remove" action="/cart/remove" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="key" value="<?= e($line['key']) ?>">
                                <button class="cart-table__remove" type="submit" aria-label="Remove <?= e($line['product']['name']) ?>">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>

        <aside class="cart-summary">
            <?= $this->partial('shop/_free-shipping', ['itemsTotal' => $itemsTotal, 'missingForFree' => $missingForFree]) ?>
            <dl class="cart-summary__list">
                <div class="cart-summary__row">
                    <dt>Products</dt>
                    <dd><?= money($itemsTotal) ?></dd>
                </div>
                <div class="cart-summary__row cart-summary__row--muted">
                    <dt>Delivery</dt>
                    <dd>chosen in the next step</dd>
                </div>
            </dl>
            <a class="button button--primary button--block" href="/checkout">Go to checkout</a>
            <a class="button button--ghost button--block" href="/">Keep shopping</a>
        </aside>
    </div>
<?php endif ?>
