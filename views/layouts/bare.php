<?php
/**
 * @var string $content
 * @var string $title
 * @var array  $theme
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> – <?= e($theme['shop_name']) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="bare">
    <?= $content ?>
</body>
</html>
