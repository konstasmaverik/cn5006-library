<?php
/**
 * Shared <head> and header for public pages (home, login, register).
 *
 * Expected variables:
 *   string $pageTitle  Title shown in the browser tab.
 *   string $bodyClass  Optional CSS class for <body>.
 *   string $extraHead  Optional extra tags for <head> (e.g. Leaflet CSS).
 */
defined('APP_ROOT') || exit;

$bodyClass ??= '';
$extraHead ??= '';
$home = BASE . 'index.php';
// On the home page the section links only scroll; elsewhere they go back to it.
$anchor = $bodyClass === 'home' ? '' : $home;

require APP_ROOT . '/includes/views/head.php';
?>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main"><?= e(__('nav.skip')) ?></a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= $home ?>">
            <img src="<?= BASE ?>pictures/logo.svg" alt="" width="32" height="32">
            <span><?= e(__('app.short')) ?><span class="sr-only">, <?= e(__('app.org')) ?></span></span>
        </a>
        <nav class="main-nav" aria-label="<?= e(__('nav.menu')) ?>">
            <button class="nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false"><?= e(__('nav.menu')) ?></button>
            <ul class="nav-links" id="site-nav">
                <li><a href="<?= $anchor ?>#services"><?= e(__('nav.services')) ?></a></li>
                <li><a href="<?= $anchor ?>#news"><?= e(__('nav.news')) ?></a></li>
                <li><a href="<?= $anchor ?>#visit"><?= e(__('nav.visit')) ?></a></li>
                <?php if (!Auth::check()): ?>
                    <li><a href="<?= BASE ?>register.php" <?= $bodyClass === 'page-register' ? 'aria-current="page"' : '' ?>><?= e(__('nav.register')) ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php require APP_ROOT . '/includes/views/lang_switch.php'; ?>
        <?php require APP_ROOT . '/includes/views/account_link.php'; ?>
    </div>
</header>

<?php require APP_ROOT . '/includes/views/flashes.php'; ?>
