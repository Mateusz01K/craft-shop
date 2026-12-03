<?php
/**
 * Developer bar (APP_DEBUG=1). Shows where the page came from: route → controller → views,
 * which variables each view received, and the SQL queries. Handy when you need to trace
 * where a value in a PHP view comes from.
 *
 * @var \CraftShop\App\App $dev
 */
$queries = $dev->db->log();
$ms = (microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000;
?>
<details class="dev-bar">
    <summary class="dev-bar__summary">
        <span class="dev-bar__item"><?= e($dev->routeInfo ?: '—') ?></span>
        <span class="dev-bar__item"><?= count($this->rendered()) ?> views</span>
        <span class="dev-bar__item"><?= count($queries) ?> SQL</span>
        <span class="dev-bar__item"><?= number_format($ms, 1) ?> ms</span>
    </summary>
    <div class="dev-bar__panel">
        <section class="dev-bar__section">
            <h2 class="dev-bar__heading">Views and the variables they got</h2>
            <ol class="dev-bar__list">
                <?php foreach ($this->rendered() as $view): ?>
                    <li><code>views/<?= e($view['view']) ?>.php</code>
                        <?php if ($view['vars']): ?>
                            ← <?= implode(', ', array_map(static fn ($v) => '<code>$' . e($v) . '</code>', $view['vars'])) ?>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>
            <p class="dev-bar__note">Always available: <code>$theme</code>, <code>$cartCount</code>, <code>$dev</code>.</p>
        </section>
        <section class="dev-bar__section">
            <h2 class="dev-bar__heading">SQL queries</h2>
            <ol class="dev-bar__list">
                <?php foreach ($queries as $query): ?>
                    <li><code><?= e($query['sql']) ?></code> <span class="dev-bar__time"><?= number_format($query['ms'], 2) ?> ms</span></li>
                <?php endforeach ?>
            </ol>
        </section>
    </div>
</details>
