<?php
/**
 * Account button in the top bar. It shows at a glance whether the visitor
 * is signed in: an outlined button when not, a filled one with a tick and
 * the username when signed in. On phones only the round icon is shown.
 *
 * Optional variable: string $bodyClass (marks the login page as current).
 */
defined('APP_ROOT') || exit;
?>
<?php if (Auth::check()): ?>
    <a class="header-account account-in" href="<?= BASE ?>dashboard.php" title="<?= e(__('nav.signed_in', Auth::username())) ?>">
        <?= icon('check') ?>
        <span class="sr-only"><?= e(__('nav.signed_in', '')) ?></span>
        <span class="account-text"><?= e(Auth::username()) ?></span>
    </a>
<?php else: ?>
    <a class="header-account account-out" href="<?= BASE ?>login.php" title="<?= e(__('nav.signed_out')) ?>"
       <?= ($bodyClass ?? '') === 'page-login' ? 'aria-current="page"' : '' ?>>
        <?= icon('user') ?>
        <span class="account-text"><?= e(__('nav.account')) ?></span>
        <span class="sr-only">, <?= e(__('nav.signed_out')) ?></span>
    </a>
<?php endif; ?>
