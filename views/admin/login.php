<?php
/**
 * @var ?string $error
 * @var array   $theme
 */
?>
<main class="login">
    <form class="login__card" action="/admin/login" method="post">
        <?= csrf_field() ?>
        <h1 class="login__title"><?= e($theme['shop_name']) ?></h1>
        <p class="login__subtitle">Seller panel</p>

        <div class="field<?= $error ? ' field--error' : '' ?>">
            <label class="field__label" for="password">Password</label>
            <input class="field__input" id="password" type="password" name="password" autocomplete="current-password" required autofocus
                <?= $error ? 'aria-invalid="true" aria-describedby="password-error"' : 'aria-describedby="password-hint"' ?>>
            <?php if ($error): ?>
                <p class="field__error" id="password-error"><?= e($error) ?></p>
            <?php else: ?>
                <p class="field__hint" id="password-hint">The demo password is in the project README.</p>
            <?php endif ?>
        </div>

        <button class="button button--primary button--block" type="submit">Sign in</button>
        <a class="login__back" href="/">← Back to the shop</a>
    </form>
</main>
