<?php
/**
 * Shop theme editor with a live preview.
 *
 * @var array $old    current settings or typed values
 * @var array $errors
 */
use CraftShop\Shop\ThemeSettings;

$field = fn (string $name, string $label, array $extra = []) => $this->partial('partials/field', ['name' => $name, 'label' => $label, 'old' => $old, 'errors' => $errors] + $extra);
?>
<div class="theme-editor">
    <form class="theme-editor__form panel js-theme-form" action="/admin/theme" method="post" novalidate
        data-preview-url="/admin/theme/preview"
        data-defaults="<?= e(json_encode(ThemeSettings::DEFAULTS, JSON_UNESCAPED_UNICODE)) ?>">
        <?= csrf_field() ?>

        <fieldset class="theme-editor__group">
            <legend class="theme-editor__legend">Name and texts</legend>
            <?= $field('shop_name', 'Shop name', ['attrs' => ['maxlength' => '40']]) ?>
            <?= $field('tagline', 'Tagline under the name', ['attrs' => ['maxlength' => '80']]) ?>
            <?= $field('hero_title', 'Home page heading', ['attrs' => ['maxlength' => '80']]) ?>
            <?= $field('hero_text', 'Text under the heading', ['type' => 'textarea', 'attrs' => ['rows' => '3', 'maxlength' => '240']]) ?>
        </fieldset>

        <fieldset class="theme-editor__group">
            <legend class="theme-editor__legend">Colours</legend>
            <div class="theme-editor__colors">
                <?php foreach (['primary' => 'Primary', 'accent' => 'Accent', 'background' => 'Background'] as $key => $label): ?>
                    <div class="color-field<?= isset($errors[$key]) ? ' color-field--error' : '' ?>">
                        <label class="color-field__label" for="f-<?= $key ?>"><?= e($label) ?></label>
                        <input class="color-field__input" id="f-<?= $key ?>" type="color" name="<?= $key ?>" value="<?= e($old[$key] ?? '#000000') ?>">
                        <output class="color-field__value" for="f-<?= $key ?>"><?= e($old[$key] ?? '') ?></output>
                        <?php if (isset($errors[$key])): ?>
                            <p class="field__error"><?= e($errors[$key]) ?></p>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>
        </fieldset>

        <fieldset class="theme-editor__group">
            <legend class="theme-editor__legend">Layout</legend>
            <div class="field">
                <label class="field__label" for="f-font">Font</label>
                <select class="field__input" id="f-font" name="font">
                    <?php foreach (ThemeSettings::FONTS as $key => $font): ?>
                        <option value="<?= e($key) ?>" <?= ($old['font'] ?? '') === $key ? 'selected' : '' ?>><?= e($font['label']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label class="field__label" for="f-radius">Corner radius: <output class="js-range-value" for="f-radius"><?= (int) ($old['radius'] ?? 0) ?></output> px</label>
                <input class="field__input field__input--range" id="f-radius" type="range" name="radius" min="0" max="24" value="<?= (int) ($old['radius'] ?? 0) ?>">
            </div>
            <div class="field">
                <label class="field__label" for="f-columns">Products per row: <output class="js-range-value" for="f-columns"><?= (int) ($old['columns'] ?? 3) ?></output></label>
                <input class="field__input field__input--range" id="f-columns" type="range" name="columns" min="2" max="4" value="<?= (int) ($old['columns'] ?? 3) ?>">
            </div>
            <input type="hidden" name="show_badges" value="0">
            <label class="checkbox">
                <input class="checkbox__input" type="checkbox" name="show_badges" value="1" <?= !empty($old['show_badges']) ? 'checked' : '' ?>>
                <span class="checkbox__label">Show sale badges (−15%)</span>
            </label>
        </fieldset>

        <div class="theme-editor__actions">
            <p class="theme-editor__status js-theme-status" aria-live="polite"></p>
            <button class="button button--ghost js-theme-reset" type="button">Restore defaults</button>
            <button class="button button--primary" type="submit">Save theme</button>
        </div>
    </form>

    <section class="theme-editor__preview" aria-label="Shop preview">
        <div class="theme-editor__toolbar">
            <span class="theme-editor__toolbar-label">Preview</span>
            <div class="segmented" role="group" aria-label="Preview width">
                <button class="segmented__button segmented__button--active js-preview-size" type="button" data-width="100%">Desktop</button>
                <button class="segmented__button js-preview-size" type="button" data-width="390px">Phone</button>
            </div>
        </div>
        <div class="theme-editor__frame-wrap">
            <iframe class="theme-editor__frame js-theme-frame" src="/?preview=1" title="Shop preview"></iframe>
        </div>
    </section>
</div>
