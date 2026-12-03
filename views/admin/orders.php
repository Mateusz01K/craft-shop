<?php
/**
 * @var list<array> $orders
 * @var string      $status active status filter ('' = all)
 * @var string      $q
 */
use CraftShop\Shop\OrderRepository;
use CraftShop\Shop\Shipping;

$tabs = ['' => 'All'] + OrderRepository::STATUSES;
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Order status">
        <?php foreach ($tabs as $value => $label): ?>
            <a class="tabs__link<?= $status === $value ? ' tabs__link--active' : '' ?>" href="<?= e(url('/admin/orders', ['status' => $value, 'q' => $q])) ?>"
                <?= $status === $value ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach ?>
    </nav>
    <form class="toolbar__filters" action="/admin/orders" method="get">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <label class="visually-hidden" for="orders-q">Search</label>
        <input class="field__input field__input--small" id="orders-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Number, customer, email">
        <button class="button button--small button--ghost" type="submit">Search</button>
    </form>
</div>

<?php if (!$orders): ?>
    <p class="panel__empty">No orders match these filters.</p>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th class="data-table__head" scope="col">Number</th>
                <th class="data-table__head" scope="col">Date</th>
                <th class="data-table__head" scope="col">Customer</th>
                <th class="data-table__head" scope="col">Delivery / payment</th>
                <th class="data-table__head data-table__head--right" scope="col">Amount</th>
                <th class="data-table__head" scope="col">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
                <tr class="data-table__row">
                    <td class="data-table__cell"><a href="/admin/orders/<?= (int) $order['id'] ?>"><?= e($order['number']) ?></a></td>
                    <td class="data-table__cell"><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></td>
                    <td class="data-table__cell">
                        <?= e($order['customer_name']) ?>
                        <span class="data-table__meta"><?= (int) $order['items_count'] ?> pcs</span>
                    </td>
                    <td class="data-table__cell">
                        <?= e(Shipping::METHODS[$order['shipping_method']]['label'] ?? $order['shipping_method']) ?>
                        <span class="data-table__meta"><?= e(Shipping::PAYMENTS[$order['payment_method']]['label'] ?? $order['payment_method']) ?></span>
                    </td>
                    <td class="data-table__cell data-table__cell--right"><?= money((int) $order['total']) ?></td>
                    <td class="data-table__cell">
                        <label class="visually-hidden" for="status-<?= (int) $order['id'] ?>">Status of <?= e($order['number']) ?></label>
                        <select class="status-select status-select--<?= e($order['status']) ?> js-order-status" id="status-<?= (int) $order['id'] ?>"
                            data-url="/admin/orders/<?= (int) $order['id'] ?>/status" data-current="<?= e($order['status']) ?>">
                            <?php foreach (OrderRepository::STATUSES as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $order['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
<?php endif ?>
