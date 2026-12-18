<?php
/**
 * One-time flash messages (success / error / info).
 */
defined('APP_ROOT') || exit;

$flashes = pullFlashes();
if ($flashes): ?>
    <div class="flash-stack container" role="status">
        <?php foreach ($flashes as $flash): ?>
            <p class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
