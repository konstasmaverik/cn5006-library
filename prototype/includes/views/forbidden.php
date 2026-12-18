<?php
/**
 * "Forbidden Action" page (sent with status 403), shown when a user opens a
 * page that belongs to another role. Rendered inside the dashboard layout.
 */
defined('APP_ROOT') || exit;

$activeHref = '';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<div class="message-card forbidden" role="alert">
    <span class="message-icon"><?= icon('lock') ?></span>
    <p class="message-code"><?= e(__('forbidden.code')) ?></p>
    <h1><?= e(__('forbidden.title')) ?></h1>
    <p><?= e(__('forbidden.text')) ?></p>
    <a class="btn" href="<?= BASE ?>dashboard.php"><?= e(__('forbidden.back')) ?></a>
</div>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
