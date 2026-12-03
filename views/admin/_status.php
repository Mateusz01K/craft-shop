<?php
/** @var string $status */
use CraftShop\Shop\OrderRepository;
?>
<span class="status-pill status-pill--<?= e($status) ?>"><?= e(OrderRepository::STATUSES[$status] ?? $status) ?></span>
