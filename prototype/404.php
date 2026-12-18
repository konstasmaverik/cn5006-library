<?php
/**
 * "Page not found" (HTTP 404). The web server shows this page for any
 * address that does not exist, so links are built from the app root URL.
 */
declare(strict_types=1);

define('BASE', rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/');
require __DIR__ . '/includes/bootstrap.php';

http_response_code(404);
$pageTitle = __('notfound.title');
require __DIR__ . '/includes/views/header.php';
?>
<main id="main" class="form-page">
    <div class="container narrow">
        <div class="message-card">
            <span class="message-icon"><?= icon('book') ?></span>
            <p class="message-code"><?= e(__('notfound.code')) ?></p>
            <h1><?= e(__('notfound.title')) ?></h1>
            <p><?= e(__('notfound.text')) ?></p>
            <a class="btn" href="<?= BASE ?>index.php"><?= e(__('notfound.back')) ?></a>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/views/footer.php'; ?>
