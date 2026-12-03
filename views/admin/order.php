<?php
/**
 * @var array $order order with its lines
 */
use CraftShop\Shop\OrderRepository;
use CraftShop\Shop\Shipping;
?>
<div class="admin-columns admin-columns--wide-left">
    <section class="panel">
        <header class="panel__header">
            <h2 class="panel__title">Items</h2>
            <?= $this->partial('admin/_status', ['status' => $order['status']]) ?>
        </header>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table__head" scope="col">Product</th>
                    <th class="data-table__head data-table__head--right" scope="col">Price</th>
                    <th class="data-table__head data-table__head--right" scope="col">Qty</th>
                    <th class="data-table__head data-table__head--right" scope="col">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order['items'] as $item): ?>
                    <tr class="data-table__row">
                        <td class="data-table__cell">
                            <?php if ($item['product_id']): ?>
                                <a href="/admin/products/<?= (int) $item['product_id'] ?>"><?= e($item['name']) ?></a>
                            <?php else: ?>
                                <?= e($item['name']) ?>
                            <?php endif ?>
                            <?php if ($item['variant']): ?>
                                <span class="data-table__meta">size <?= e($item['variant']) ?></span>
                            <?php endif ?>
                        </td>
                        <td class="data-table__cell data-table__cell--right"><?= money((int) $item['unit_price']) ?></td>
                        <td class="data-table__cell data-table__cell--right"><?= (int) $item['qty'] ?></td>
                        <td class="data-table__cell data-table__cell--right"><?= money($item['unit_price'] * $item['qty']) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
            <tfoot>
                <tr>
                    <td class="data-table__cell" colspan="3">Delivery and payment</td>
                    <td class="data-table__cell data-table__cell--right"><?= money((int) $order['shipping_cost']) ?></td>
                </tr>
                <tr>
                    <th class="data-table__cell" colspan="3" scope="row">Total</th>
                    <td class="data-table__cell data-table__cell--right"><strong><?= money((int) $order['total']) ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </section>

    <div class="admin-stack">
        <section class="panel">
            <h2 class="panel__title">Customer</h2>
            <dl class="details">
                <dt>Name</dt><dd><?= e($order['customer_name']) ?></dd>
                <dt>Email</dt><dd><a href="mailto:<?= e($order['email']) ?>"><?= e($order['email']) ?></a></dd>
                <dt>Phone</dt><dd><?= e($order['phone']) ?></dd>
                <?php if ($order['street']): ?>
                    <dt>Address</dt><dd><?= e($order['street']) ?><br><?= e($order['postal_code']) ?> <?= e($order['city']) ?></dd>
                <?php endif ?>
                <dt>Delivery</dt><dd><?= e(Shipping::METHODS[$order['shipping_method']]['label'] ?? $order['shipping_method']) ?></dd>
                <dt>Payment</dt><dd><?= e(Shipping::PAYMENTS[$order['payment_method']]['label'] ?? $order['payment_method']) ?></dd>
                <dt>Placed</dt><dd><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></dd>
                <?php if ($order['notes']): ?>
                    <dt>Notes</dt><dd><?= nl2br(e($order['notes'])) ?></dd>
                <?php endif ?>
            </dl>
        </section>

        <form class="panel" action="/admin/orders/<?= (int) $order['id'] ?>/status" method="post">
            <?= csrf_field() ?>
            <h2 class="panel__title">Change status</h2>
            <label class="visually-hidden" for="order-status">Status</label>
            <select class="field__input" id="order-status" name="status">
                <?php foreach (OrderRepository::STATUSES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $order['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach ?>
            </select>
            <p class="field__hint">Cancelling puts the goods back in stock.</p>
            <button class="button button--primary button--block" type="submit">Save status</button>
        </form>
        <a class="product-form__back" href="/admin/orders">← Order list</a>
    </div>
</div>
