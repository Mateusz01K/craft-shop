<?php
/**
 * Checkout form. PHP calculates the delivery cost (Shipping::cost); jQuery only refreshes the summary
 * when the delivery changes, using the same prices stored in data-* attributes.
 *
 * @var list<array>           $lines
 * @var int                   $itemsTotal
 * @var array<string, mixed>  $old    typed values
 * @var array<string, string> $errors validation errors by field
 */
use CraftShop\Shop\Shipping;

$shipping = $old['shipping_method'] ?? 'parcel_locker';
$payment = $old['payment_method'] ?? 'online';
$shippingCost = isset(Shipping::METHODS[$shipping], Shipping::PAYMENTS[$payment]) ? Shipping::cost($shipping, $payment, $itemsTotal) : 0;
$needsAddress = Shipping::METHODS[$shipping]['address'] ?? true;
$field = fn (string $name, string $label, array $extra = []) => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'old' => $old, 'errors' => $errors] + $extra);
?>
<h1 class="page-title">Checkout</h1>

<?php if ($errors): ?>
    <div class="notice notice--error" role="alert">Fix the marked fields. Your data is still in the form.</div>
<?php endif ?>

<form class="checkout js-checkout" action="/checkout" method="post" novalidate
    data-items-total="<?= $itemsTotal ?>" data-free-from="<?= Shipping::FREE_FROM ?>">
    <?= csrf_field() ?>

    <div class="checkout__main">
        <fieldset class="checkout__section">
            <legend class="checkout__legend">1. Contact details</legend>
            <div class="checkout__grid">
                <?= $field('customer_name', 'Full name', ['attrs' => ['autocomplete' => 'name', 'required' => true]]) ?>
                <?= $field('email', 'Email', ['type' => 'email', 'attrs' => ['autocomplete' => 'email', 'required' => true]]) ?>
                <?= $field('phone', 'Phone', ['type' => 'tel', 'hint' => 'For the courier or parcel locker.', 'attrs' => ['autocomplete' => 'tel', 'required' => true]]) ?>
            </div>
        </fieldset>

        <fieldset class="checkout__section">
            <legend class="checkout__legend">2. Delivery</legend>
            <div class="choice-list">
                <?php foreach (Shipping::METHODS as $key => $method): ?>
                    <label class="choice">
                        <input class="choice__input js-shipping" type="radio" name="shipping_method" value="<?= e($key) ?>"
                            data-price="<?= $method['price'] ?>" data-free="<?= $method['free'] ? 1 : 0 ?>"
                            data-cod="<?= $method['cod'] ? 1 : 0 ?>" data-address="<?= $method['address'] ? 1 : 0 ?>"
                            <?= $shipping === $key ? 'checked' : '' ?>>
                        <span class="choice__body">
                            <span class="choice__label"><?= e($method['label']) ?></span>
                            <span class="choice__meta"><?= e($method['eta']) ?></span>
                        </span>
                        <span class="choice__price">
                            <?= $method['price'] === 0 || ($method['free'] && $itemsTotal >= Shipping::FREE_FROM) ? 'free' : money($method['price']) ?>
                        </span>
                    </label>
                <?php endforeach ?>
            </div>
            <?php if (isset($errors['shipping_method'])): ?>
                <p class="field__error"><?= e($errors['shipping_method']) ?></p>
            <?php endif ?>

            <div class="checkout__address js-address" <?= $needsAddress ? '' : 'hidden' ?>>
                <?= $field('street', 'Street and number', ['attrs' => ['autocomplete' => 'street-address']]) ?>
                <div class="checkout__grid checkout__grid--postal">
                    <?= $field('postal_code', 'Postal code', ['attrs' => ['autocomplete' => 'postal-code', 'inputmode' => 'numeric', 'placeholder' => '00-000', 'maxlength' => '6']]) ?>
                    <?= $field('city', 'City', ['attrs' => ['autocomplete' => 'address-level2']]) ?>
                </div>
            </div>
        </fieldset>

        <fieldset class="checkout__section">
            <legend class="checkout__legend">3. Payment</legend>
            <div class="choice-list">
                <?php foreach (Shipping::PAYMENTS as $key => $method): ?>
                    <label class="choice">
                        <input class="choice__input js-payment" type="radio" name="payment_method" value="<?= e($key) ?>"
                            data-fee="<?= $method['fee'] ?>" data-needs-cod="<?= $method['needs_cod'] ? 1 : 0 ?>"
                            <?= $payment === $key ? 'checked' : '' ?>>
                        <span class="choice__body">
                            <span class="choice__label"><?= e($method['label']) ?></span>
                            <?php if ($method['needs_cod']): ?>
                                <span class="choice__meta">courier or pickup only</span>
                            <?php endif ?>
                        </span>
                        <span class="choice__price"><?= $method['fee'] ? '+ ' . money($method['fee']) : '' ?></span>
                    </label>
                <?php endforeach ?>
            </div>
            <?php if (isset($errors['payment_method'])): ?>
                <p class="field__error"><?= e($errors['payment_method']) ?></p>
            <?php endif ?>
        </fieldset>

        <fieldset class="checkout__section">
            <legend class="checkout__legend">4. Notes</legend>
            <?= $field('notes', 'Order notes (optional)', ['type' => 'textarea', 'attrs' => ['rows' => '3', 'maxlength' => '500']]) ?>
        </fieldset>
    </div>

    <aside class="checkout__summary order-summary">
        <h2 class="order-summary__title">Summary</h2>
        <ul class="order-summary__items">
            <?php foreach ($lines as $line): ?>
                <li class="order-summary__item">
                    <span><?= e($line['product']['name']) ?><?= $line['variant'] ? ' (' . e($line['variant']) . ')' : '' ?> × <?= $line['qty'] ?></span>
                    <span><?= money($line['total']) ?></span>
                </li>
            <?php endforeach ?>
        </ul>
        <dl class="order-summary__totals">
            <div class="order-summary__row"><dt>Products</dt><dd><?= money($itemsTotal) ?></dd></div>
            <div class="order-summary__row"><dt>Delivery and payment</dt><dd class="js-summary-shipping"><?= money($shippingCost) ?></dd></div>
            <div class="order-summary__row order-summary__row--total"><dt>To pay</dt><dd class="js-summary-total"><?= money($itemsTotal + $shippingCost) ?></dd></div>
        </dl>

        <div class="field<?= isset($errors['terms']) ? ' field--error' : '' ?>">
            <label class="checkbox">
                <input class="checkbox__input" type="checkbox" name="terms" value="1" <?= !empty($old['terms']) ? 'checked' : '' ?>>
                <span class="checkbox__label">I accept the shop terms (demo)</span>
            </label>
            <?php if (isset($errors['terms'])): ?>
                <p class="field__error"><?= e($errors['terms']) ?></p>
            <?php endif ?>
        </div>

        <button class="button button--primary button--large button--block" type="submit">Place order</button>
        <p class="order-summary__note">This is a demo shop: nothing will be shipped or charged.</p>
    </aside>
</form>
