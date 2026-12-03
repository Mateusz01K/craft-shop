<?php
/**
 * Quantity change for a cart line. Without JS it works with the "Update" button; with JS it submits itself.
 *
 * @var array $line line from Cart::lines()
 */
$inputId = 'qty-' . md5($line['key'] . ($context ?? ''));
?>
<form class="qty qty--small js-cart-qty" action="/cart/update" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="key" value="<?= e($line['key']) ?>">
    <button class="qty__button js-qty-step" type="button" data-step="-1" aria-label="Fewer">−</button>
    <label class="visually-hidden" for="<?= $inputId ?>">Quantity</label>
    <input class="qty__input" id="<?= $inputId ?>" type="number" name="qty" value="<?= $line['qty'] ?>" min="0" max="<?= $line['product']['stock'] ?>">
    <button class="qty__button js-qty-step" type="button" data-step="1" aria-label="More">+</button>
    <noscript><button class="button button--small" type="submit">Update</button></noscript>
</form>
