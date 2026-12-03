<?php
/**
 * Home page and category page.
 *
 * @var list<array> $products   products after filtering (ProductRepository::search)
 * @var array       $filters    ['q', 'sort', 'in_stock', 'on_sale'] from the URL
 * @var ?array      $category   current category or null
 * @var list<array> $categories categories with product counts
 * @var string      $basePath   filter form action
 * @var array       $theme
 */
use CraftShop\Shop\ProductRepository;

$searching = $filters['q'] !== '';
$heading = $category['name'] ?? ($searching ? 'Results for "' . $filters['q'] . '"' : 'All products');
$headingTag = $category || $searching ? 'h1' : 'h2';
?>
<?php if (!$category && !$searching): ?>
    <section class="hero">
        <div class="hero__content">
            <h1 class="hero__title" data-theme-text="hero_title"><?= e($theme['hero_title']) ?></h1>
            <p class="hero__text" data-theme-text="hero_text"><?= e($theme['hero_text']) ?></p>
            <a class="button button--accent" href="#products">See the products</a>
        </div>
        <div class="hero__art" aria-hidden="true">
            <span class="hero__shape hero__shape--one"></span>
            <span class="hero__shape hero__shape--two"></span>
            <span class="hero__shape hero__shape--three"></span>
        </div>
    </section>
<?php endif ?>

<div class="catalog" id="products">
    <aside class="catalog__sidebar">
        <nav class="category-nav" aria-label="Categories">
            <h2 class="category-nav__title">Categories</h2>
            <ul class="category-nav__list">
                <li>
                    <a class="category-nav__link<?= !$category ? ' category-nav__link--active' : '' ?>" href="/">All</a>
                </li>
                <?php foreach ($categories as $item): ?>
                    <?php $active = $category && $category['id'] === $item['id']; ?>
                    <li>
                        <a class="category-nav__link<?= $active ? ' category-nav__link--active' : '' ?>"
                            href="/category/<?= e($item['slug']) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                            <?= e($item['name']) ?>
                            <span class="category-nav__count"><?= (int) $item['product_count'] ?></span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>
    </aside>

    <section class="catalog__content">
        <header class="catalog__header">
            <<?= $headingTag ?> class="catalog__title"><?= e($heading) ?></<?= $headingTag ?>>
            <p class="catalog__count js-product-count"><?= plural(count($products), 'product', 'products') ?></p>
        </header>

        <form class="filters js-filters" action="<?= e($basePath) ?>" method="get">
            <div class="filters__group filters__group--search">
                <label class="visually-hidden" for="filter-q">Search</label>
                <input class="filters__input" id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search this category">
            </div>
            <div class="filters__group">
                <label class="filters__label" for="filter-sort">Sort</label>
                <select class="filters__select" id="filter-sort" name="sort">
                    <?php foreach (ProductRepository::SORTS as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <label class="filters__check">
                <input type="checkbox" name="in_stock" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>> In stock only
            </label>
            <label class="filters__check">
                <input type="checkbox" name="on_sale" value="1" <?= $filters['on_sale'] ? 'checked' : '' ?>> On sale
            </label>
            <noscript><button class="button button--small" type="submit">Filter</button></noscript>
        </form>

        <div class="catalog__grid js-product-grid" aria-live="polite">
            <?= $this->partial('shop/_product-grid', ['products' => $products, 'filters' => $filters]) ?>
        </div>
    </section>
</div>
