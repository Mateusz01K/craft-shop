<?php
/**
 * Seller panel layout.
 *
 * @var string $content
 * @var string $title
 * @var array  $theme
 * @var ?\CraftShop\App\App $dev
 */
use CraftShop\App\Csrf;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$nav = [
    '/admin' => 'Dashboard',
    '/admin/products' => 'Products',
    '/admin/orders' => 'Orders',
    '/admin/theme' => 'Shop theme',
];
$isActive = static fn (string $href): bool => $href === '/admin' ? $path === '/admin' : str_starts_with((string) $path, $href);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> – <?= e($theme['shop_name']) ?> panel</title>
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="admin">
    <aside class="admin__sidebar">
        <a class="admin__brand" href="/admin">
            <span class="admin__brand-name"><?= e($theme['shop_name']) ?></span>
            <span class="admin__brand-label">seller panel</span>
        </a>
        <nav class="admin-nav" aria-label="Panel">
            <ul class="admin-nav__list">
                <?php foreach ($nav as $href => $label): ?>
                    <li>
                        <a class="admin-nav__link<?= $isActive($href) ? ' admin-nav__link--active' : '' ?>" href="<?= $href ?>"
                            <?= $isActive($href) ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>
        <div class="admin__sidebar-footer">
            <a class="admin-nav__link" href="/" target="_blank" rel="noopener">Open shop ↗</a>
            <form action="/admin/logout" method="post">
                <?= csrf_field() ?>
                <button class="admin-nav__link admin-nav__link--button" type="submit">Sign out</button>
            </form>
        </div>
    </aside>

    <main class="admin__main">
        <header class="admin__header">
            <h1 class="admin__title"><?= e($title) ?></h1>
        </header>
        <?= $this->partial('partials/flash') ?>
        <?= $content ?>
    </main>

    <div class="toast js-toast" role="status" aria-live="polite"></div>

    <script src="<?= asset('vendor/jquery.min.js') ?>"></script>
    <script src="<?= asset('js/admin.js') ?>"></script>
    <?php if ($dev): ?>
        <?= $this->partial('partials/dev-bar') ?>
    <?php endif ?>
</body>
</html>
