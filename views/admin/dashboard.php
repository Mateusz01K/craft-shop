<?php
/**
 * @var array       $stats    OrderRepository::stats()
 * @var list<array> $latest   latest orders
 * @var list<array> $lowStock products with low stock
 */
$cards = [
    ['Orders today', (string) $stats['orders_today'], '/admin/orders'],
    ['Sales, last 7 days', money($stats['revenue_7d']), '/admin/orders'],
    ['To handle', (string) $stats['waiting'], '/admin/orders?status=new'],
    ['Running low (< 5 pcs)', (string) $stats['low_stock'], '/admin/products'],
];
?>
<div class="stat-grid">
    <?php foreach ($cards as [$label, $value, $href]): ?>
        <a class="stat-card" href="<?= e($href) ?>">
            <span class="stat-card__label"><?= e($label) ?></span>
            <span class="stat-card__value"><?= e($value) ?></span>
        </a>
    <?php endforeach ?>
</div>

<div class="admin-columns">
    <section class="panel">
        <header class="panel__header">
            <h2 class="panel__title">Latest orders</h2>
            <a class="panel__link" href="/admin/orders">All orders</a>
        </header>
        <table class="data-table">
            <tbody>
                <?php foreach ($latest as $order): ?>
                    <tr class="data-table__row">
                        <td class="data-table__cell"><a href="/admin/orders/<?= (int) $order['id'] ?>"><?= e($order['number']) ?></a></td>
                        <td class="data-table__cell"><?= e($order['customer_name']) ?></td>
                        <td class="data-table__cell data-table__cell--right"><?= money((int) $order['total']) ?></td>
                        <td class="data-table__cell"><?= $this->partial('admin/_status', ['status' => $order['status']]) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </section>

    <section class="panel">
        <header class="panel__header">
            <h2 class="panel__title">Running low</h2>
            <a class="panel__link" href="/admin/products">Products</a>
        </header>
        <?php if (!$lowStock): ?>
            <p class="panel__empty">Everything is well stocked.</p>
        <?php else: ?>
            <ul class="stock-list">
                <?php foreach ($lowStock as $product): ?>
                    <li class="stock-list__item">
                        <a href="/admin/products/<?= $product['id'] ?>"><?= e($product['name']) ?></a>
                        <span class="stock-list__qty<?= $product['stock'] === 0 ? ' stock-list__qty--out' : '' ?>"><?= $product['stock'] ?> pcs</span>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>
</div>
