<?php
/**
 * Shop layout.
 *
 * @var string $content   HTML of the controller's view
 * @var array  $theme     theme editor settings (ThemeSettings::all)
 * @var int    $cartCount number of pieces in the cart
 * @var ?\CraftShop\App\App $dev the app when APP_DEBUG=1 (developer bar)
 */
use CraftShop\App\Csrf;
use CraftShop\Shop\ThemeSettings;

// Shop opened in the theme editor iframe (admin → Shop theme)
$preview = ($_GET['preview'] ?? '') === '1';
$pageTitle = !empty($title) ? $title . ' – ' . $theme['shop_name'] : $theme['shop_name'] . ' – ' . $theme['tagline'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><circle cx='8' cy='8' r='7' fill='<?= rawurlencode($theme['primary']) ?>'/></svg>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <style id="theme-vars"><?= ThemeSettings::cssVariables($theme) ?></style>
</head>
<body class="page<?= $preview ? ' page--preview' : '' ?>">
    <a class="skip-link" href="#content">Skip to content</a>

    <header class="header">
        <div class="header__inner container">
            <a class="header__logo" href="/">
                <span class="header__name" data-theme-text="shop_name"><?= e($theme['shop_name']) ?></span>
                <span class="header__tagline" data-theme-text="tagline"><?= e($theme['tagline']) ?></span>
            </a>

            <form class="header__search search" action="/" method="get" role="search">
                <label class="visually-hidden" for="header-q">Search the shop</label>
                <input class="search__input" id="header-q" type="search" name="q" placeholder="Search, e.g. mug" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
                <button class="search__button" type="submit" aria-label="Search">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                </button>
            </form>

            <a class="header__cart cart-button js-cart-toggle" href="/cart" aria-controls="cart-drawer" aria-expanded="false">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14l-1.5 12h-11z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                <span class="cart-button__label">Cart</span>
                <span class="cart-button__count js-cart-count<?= $cartCount === 0 ? ' cart-button__count--empty' : '' ?>"><?= $cartCount ?></span>
            </a>
        </div>
    </header>

    <main class="main container" id="content">
        <?= $this->partial('partials/flash') ?>
        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="footer__inner container">
            <p class="footer__text"><strong data-theme-text="shop_name"><?= e($theme['shop_name']) ?></strong> · demo shop, orders are not fulfilled.</p>
            <ul class="footer__links">
                <li><a class="footer__link" href="/feed/price-comparison.xml">XML feed for price comparison sites</a></li>
                <li><a class="footer__link" href="/admin">Seller panel</a></li>
            </ul>
        </div>
    </footer>

    <div class="cart-drawer" id="cart-drawer" hidden>
        <div class="cart-drawer__overlay js-cart-close"></div>
        <section class="cart-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title">
            <header class="cart-drawer__header">
                <h2 class="cart-drawer__title" id="cart-drawer-title">Cart</h2>
                <button class="cart-drawer__close js-cart-close" type="button" aria-label="Close cart">&times;</button>
            </header>
            <div class="cart-drawer__body js-cart-drawer-body">
                <p class="cart-drawer__loading">Loading cart…</p>
            </div>
        </section>
    </div>

    <div class="toast js-toast" role="status" aria-live="polite"></div>

    <script src="<?= asset('vendor/jquery.min.js') ?>"></script>
    <script src="<?= asset('js/shop.js') ?>"></script>
    <?php if ($dev && !$preview): ?>
        <?= $this->partial('partials/dev-bar') ?>
    <?php endif ?>
</body>
</html>
