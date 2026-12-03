<?php
/**
 * Form field with a label and a validation error.
 *
 * @var string  $name
 * @var string  $label
 * @var array   $old    previously typed values
 * @var array   $errors validation errors from PHP
 * @var ?string $type   "text" by default; "textarea" gives a multi-line field
 * @var ?string $hint
 * @var ?array  $attrs  extra attributes, e.g. ['autocomplete' => 'email']
 */
$type ??= 'text';
$hint ??= null;
$attrs ??= [];
$extraClass = isset($attrs['class']) ? ' ' . $attrs['class'] : '';
unset($attrs['class']);
$id = 'f-' . $name;
$error = $errors[$name] ?? null;
$value = $old[$name] ?? '';
$describedBy = trim(($error ? $id . '-error ' : '') . ($hint ? $id . '-hint' : ''));

$attrHtml = '';
foreach ($attrs as $attr => $attrValue) {
    $attrHtml .= ' ' . e($attr) . ($attrValue === true ? '' : '="' . e($attrValue) . '"');
}
?>
<div class="field<?= $error ? ' field--error' : '' ?>">
    <label class="field__label" for="<?= e($id) ?>"><?= e($label) ?></label>
    <?php if ($type === 'textarea'): ?>
        <textarea class="field__input field__input--textarea<?= e($extraClass) ?>" id="<?= e($id) ?>" name="<?= e($name) ?>"
            <?= $describedBy ? 'aria-describedby="' . e($describedBy) . '"' : '' ?>
            <?= $error ? 'aria-invalid="true"' : '' ?><?= $attrHtml ?>><?= e($value) ?></textarea>
    <?php else: ?>
        <input class="field__input field__input--<?= e($type) ?><?= e($extraClass) ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>"
            <?= $describedBy ? 'aria-describedby="' . e($describedBy) . '"' : '' ?>
            <?= $error ? 'aria-invalid="true"' : '' ?><?= $attrHtml ?>>
    <?php endif ?>
    <?php if ($hint): ?>
        <p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p>
    <?php endif ?>
    <?php if ($error): ?>
        <p class="field__error" id="<?= e($id) ?>-error"><?= e($error) ?></p>
    <?php endif ?>
</div>
