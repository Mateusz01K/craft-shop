<?php $flash = take_flash(); ?>
<?php if ($flash): ?>
    <div class="notice notice--<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
<?php endif ?>
