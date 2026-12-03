<?php
/**
 * @var int $itemsTotal
 * @var int $missingForFree
 */
use CraftShop\Shop\Shipping;

$percent = min(100, (int) round($itemsTotal * 100 / Shipping::FREE_FROM));
?>
<div class="free-shipping<?= $missingForFree === 0 ? ' free-shipping--done' : '' ?>">
    <p class="free-shipping__text">
        <?php if ($missingForFree === 0): ?>
            You get <strong>free delivery</strong> by parcel locker or courier.
        <?php else: ?>
            Add <strong><?= money($missingForFree) ?></strong> more for free delivery.
        <?php endif ?>
    </p>
    <div class="free-shipping__bar" role="progressbar" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Progress to free delivery">
        <span class="free-shipping__fill" style="width: <?= $percent ?>%"></span>
    </div>
</div>
