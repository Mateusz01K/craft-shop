<?php
/**
 * @var list<array> $lines
 * @var int         $itemsTotal
 * @var int         $missingForFree
 */
?>
<h1 class="page-title">Cart</h1>
<div class="js-cart-page">
    <?= $this->partial('shop/_cart-content', ['lines' => $lines, 'itemsTotal' => $itemsTotal, 'missingForFree' => $missingForFree]) ?>
</div>
