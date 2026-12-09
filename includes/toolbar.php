<?php
/*
 * toolbar.php - accessibility toolbar on every page.
 * aria-pressed tells screen readers which option is on (set by main.js).
 */
?>
<div class="toolbar" role="region" aria-label="<?= e(t('Accessibility options')) ?>">
    <div class="container toolbar-row">
        <button type="button" data-pref="text" data-value="1" aria-pressed="true">A<span class="visually-hidden"> <?= e(t('normal text')) ?></span></button>
        <button type="button" data-pref="text" data-value="2" aria-pressed="false">A+<span class="visually-hidden"> <?= e(t('large text')) ?></span></button>
        <button type="button" data-pref="text" data-value="3" aria-pressed="false">A++<span class="visually-hidden"> <?= e(t('largest text')) ?></span></button>
        <button type="button" data-pref="contrast" data-value="high" data-off="normal" aria-pressed="false"><?= e(t('High contrast')) ?></button>
        <button type="button" data-pref="lite" data-value="on" data-off="off" aria-pressed="false"><?= e(t('Lite Mode')) ?></button>
    </div>
</div>
