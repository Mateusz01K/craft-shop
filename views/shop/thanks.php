<?php
/**
 * @var array $order order with its lines (OrderRepository::findByNumber)
 */
use CraftShop\Shop\Shipping;
?>
<section class="thanks">
    <p class="thanks__eyebrow">Order received</p>
    <h1 class="thanks__title">Thank you, <?= e(explode(' ', $order['customer_name'])[0]) ?>!</h1>
    <p class="thanks__text">
        Order number: <strong><?= e($order['number']) ?></strong>.
        We will send a confirmation to <strong><?= e($order['email']) ?></strong> (in the demo nothing is sent).
    </p>

    <div class="thanks__payment notice notice--info">
        <?php if ($order['payment_method'] === 'online'): ?>
            Online payment received (simulated). The order is marked as paid.
        <?php elseif ($order['payment_method'] === 'bank_transfer'): ?>
            Please transfer <strong><?= money((int) $order['total']) ?></strong> with <strong><?= e($order['number']) ?></strong> as the reference.
            We ship once the payment arrives.
        <?php else: ?>
            You will pay <strong><?= money((int) $order['total']) ?></strong> on delivery.
        <?php endif ?>
    </div>

    <table class="summary-table">
        <tbody>
            <?php foreach ($order['items'] as $item): ?>
                <tr>
                    <td><?= e($item['name']) ?><?= $item['variant'] ? ' (' . e($item['variant']) . ')' : '' ?> × <?= (int) $item['qty'] ?></td>
                    <td class="summary-table__amount"><?= money($item['unit_price'] * $item['qty']) ?></td>
                </tr>
            <?php endforeach ?>
            <tr>
                <td><?= e(Shipping::METHODS[$order['shipping_method']]['label'] ?? $order['shipping_method']) ?>, <?= e(mb_strtolower(Shipping::PAYMENTS[$order['payment_method']]['label'] ?? '')) ?></td>
                <td class="summary-table__amount"><?= money((int) $order['shipping_cost']) ?></td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <th scope="row">Total</th>
                <td class="summary-table__amount"><strong><?= money((int) $order['total']) ?></strong></td>
            </tr>
        </tfoot>
    </table>

    <a class="button button--primary" href="/">Back to the shop</a>
</section>
