<?php
/**
 * Member: history of returned loans.
 * Access: ROLE_MEMBER only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_MEMBER);

$loans = Loan::listing(true, (int) Auth::id());

$pageTitle  = __('menu.history');
$activeHref = 'member/history.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.history.desc'), $activeHref) ?>
<?php if (!$loans): ?>
    <?= emptyState(__('loan.no_history'), 'catalog.php', __('res.browse')) ?>
<?php endif; ?>
<ul class="records">
    <?php foreach ($loans as $l): ?>
        <li>
            <?= bookCover($l['title']) ?>
            <div class="record-main">
                <h2><?= e($l['title']) ?></h2>
                <p class="muted"><?= e($l['author']) ?></p>
                <p><?= badge(__('loan.period', fmtDate($l['loan_date']), fmtDate($l['return_date']))) ?></p>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
