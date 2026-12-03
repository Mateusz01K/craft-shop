<?php
/**
 * @var int    $status
 * @var string $message
 */
?>
<section class="error-page">
    <p class="error-page__code"><?= $status ?></p>
    <h1 class="error-page__title"><?= e($message) ?></h1>
    <a class="button button--primary" href="<?= str_starts_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/admin') ? '/admin' : '/' ?>">Back to the home page</a>
</section>
