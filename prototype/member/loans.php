<?php
/**
 * Member: books currently borrowed and their return dates.
 * Access: ROLE_MEMBER only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_MEMBER);

$loans = Loan::listing(false, (int) Auth::id());

$pageTitle  = __('menu.my_loans');
$activeHref = 'member/loans.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.my_loans.desc'), $activeHref) ?>
<?php if (!$loans): ?>
    <?= emptyState(__('loan.none'), 'catalog.php', __('res.browse')) ?>
<?php endif; ?>
<ul class="records">
    <?php foreach ($loans as $l): ?>
        <li<?= $l['due_date'] < date('Y-m-d') ? ' class="is-late"' : '' ?>>
            <?= bookCover($l['title']) ?>
            <div class="record-main">
                <h2><?= e($l['title']) ?></h2>
                <p class="muted"><?= e($l['author']) ?> · <?= e(__('loan.since', fmtDate($l['loan_date']))) ?></p>
                <p><?= dueText($l['due_date']) ?></p>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
