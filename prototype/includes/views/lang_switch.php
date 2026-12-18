<?php
/**
 * Language switcher (Ελληνικά | English). Keeps the current page and query string.
 */
defined('APP_ROOT') || exit;

$langNames = ['el' => 'Ελληνικά', 'en' => 'English'];
?>
<div class="lang-switch" role="group" aria-label="<?= e(__('nav.lang')) ?>">
    <?php foreach (Lang::SUPPORTED as $i => $code): ?>
        <?= $i > 0 ? '<span class="sep" aria-hidden="true">|</span>' : '' ?>
        <a href="<?= e(Lang::switchUrl($code)) ?>" lang="<?= $code ?>" hreflang="<?= $code ?>"
           <?= $code === Lang::current() ? 'class="active" aria-current="true"' : '' ?>><span class="lang-full"><?= $langNames[$code] ?></span><span class="lang-short" aria-hidden="true"><?= strtoupper($code) ?></span></a>
    <?php endforeach; ?>
</div>
