<?php
/**
 * Product grid. Rendered inside the page, or on its own when jQuery asks for new filter results.
 *
 * @var list<array> $products
 * @var array       $filters
 */
?>
<?php if (!$products): ?>
    <div class="empty-state">
        <p class="empty-state__text">Nothing found. Change the filters or try another search.</p>
        <a class="button button--ghost" href="/">Show all products</a>
    </div>
<?php else: ?>
    <ul class="product-grid">
        <?php foreach ($products as $product): ?>
            <li class="product-grid__item">
                <?= $this->partial('shop/_product-card', ['product' => $product]) ?>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
