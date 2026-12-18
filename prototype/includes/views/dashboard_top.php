<?php
/**
 * Common dashboard layout – top part.
 * Renders the top bar and the role-based menu (sidebar on desktop,
 * bottom navigation bar on mobile). Close with dashboard_bottom.php.
 *
 * Expected variables:
 *   string $pageTitle
 *   string $activeHref  Menu item to highlight, e.g. "member/catalog.php".
 *   bool   $live        Optional; false turns automatic refreshing off.
 */
defined('APP_ROOT') || exit;

$menu = dashboardMenu((int) Auth::roleId());

require APP_ROOT . '/includes/views/head.php';
?>
<body class="dashboard">
<a class="skip-link" href="#main"><?= e(__('nav.skip')) ?></a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= BASE ?>index.php">
            <img src="<?= BASE ?>pictures/logo.svg" alt="" width="32" height="32">
            <span class="brand-name"><?= e(__('app.short')) ?></span>
        </a>
        <?php require APP_ROOT . '/includes/views/lang_switch.php'; ?>
        <?php require APP_ROOT . '/includes/views/account_link.php'; ?>
        <form method="post" action="<?= BASE ?>logout.php">
            <?= Csrf::field() ?>
            <button type="submit" class="link-button"><?= e(__('nav.logout')) ?></button>
        </form>
    </div>
</header>

<div class="container dash-shell">
    <nav class="dash-nav" aria-label="<?= e(__('nav.menu')) ?>">
        <ul>
            <?php foreach ($menu as $item): ?>
                <li>
                    <a href="<?= BASE . e($item['href']) ?>"
                       <?= ($activeHref ?? '') === $item['href'] ? 'aria-current="page"' : '' ?>>
                        <?= icon($item['icon']) ?>
                        <span><?= e(__($item['key'])) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <main class="dash-main" id="main">
        <?php require APP_ROOT . '/includes/views/flashes.php'; ?>
        <p class="sync-note" role="status" data-live-note data-message="<?= e(__('sync.updated')) ?>"></p>
        <div<?= ($live ?? true) ? ' data-live="' . BASE . 'api/version.php"' : '' ?>>
