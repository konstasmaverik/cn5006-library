<?php
/**
 * Librarian: record returned books.
 * Access: ROLE_LIBRARIAN only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_LIBRARIAN);

if (isValidPost('returns.php')) {
    $ok = Loan::markReturned(intParam($_POST, 'loan_id'));
    flash($ok ? 'success' : 'error', __($ok ? 'loan.returned' : 'loan.not_open'));
    redirect('returns.php');
}

$open     = Loan::listing(false);
$returned = Loan::listing(true);

$pageTitle  = __('menu.returns');
$activeHref = 'librarian/returns.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.returns.desc'), $activeHref) ?>
<?php if (!$open): ?>
    <?= emptyState(__('loan.none_open')) ?>
<?php endif; ?>
<ul class="records">
    <?php foreach ($open as $l): ?>
        <li<?= $l['due_date'] < date('Y-m-d') ? ' class="is-late"' : '' ?>>
            <?= bookCover($l['title']) ?>
            <div class="record-main">
                <h2><?= e($l['title']) ?></h2>
                <p class="muted"><?= e($l['username']) ?> · <?= e(__('loan.since', fmtDate($l['loan_date']))) ?> · <?= e(__('book.copy', $l['book_id'])) ?></p>
                <p><?= dueText($l['due_date']) ?></p>
            </div>
            <form method="post" action="returns.php">
                <?= Csrf::field() ?>
                <input type="hidden" name="loan_id" value="<?= (int) $l['loan_id'] ?>">
                <button type="submit" class="btn"><?= e(__('loan.return')) ?><span class="sr-only">: <?= e($l['title']) ?></span></button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>
<?php if ($returned): ?>
    <details class="more">
        <summary><?= e(__('loan.past', count($returned))) ?></summary>
        <ul class="records">
            <?php foreach ($returned as $l): ?>
                <li>
                    <?= bookCover($l['title']) ?>
                    <div class="record-main">
                        <h2><?= e($l['title']) ?></h2>
                        <p class="muted"><?= e($l['username']) ?> · <?= e(__('loan.period', fmtDate($l['loan_date']), fmtDate($l['return_date']))) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>
<?php endif; ?>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
