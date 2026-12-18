<?php
/**
 * Librarian: record a loan from a member reservation.
 * Access: ROLE_LIBRARIAN only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_LIBRARIAN);

if (isValidPost('loans.php')) {
    $due = is_string($_POST['due_date'] ?? null) ? $_POST['due_date'] : '';
    if (!Loan::isValidDueDate($due)) {
        flash('error', __('loan.bad_date'));
    } else {
        $ok = Loan::createFromReservation(intParam($_POST, 'reservation_id'), (int) Auth::id(), $due);
        flash($ok ? 'success' : 'error', __($ok ? 'loan.created' : 'res.not_active'));
    }
    redirect('loans.php');
}

$reservations = Reservation::active();
$defaultDue   = date('Y-m-d', strtotime('+' . LOAN_DAYS . ' days'));

$pageTitle  = __('menu.new_loan');
$activeHref = 'librarian/loans.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.new_loan.desc'), $activeHref) ?>
<?php if (!$reservations): ?>
    <?= emptyState(__('res.none_active')) ?>
<?php endif; ?>
<ul class="records">
    <?php foreach ($reservations as $r): ?>
        <?php $id = (int) $r['reservation_id']; ?>
        <li id="r<?= $id ?>">
            <?= bookCover($r['title']) ?>
            <div class="record-main">
                <h2><?= e($r['title']) ?></h2>
                <p class="muted"><?= e($r['username']) ?> · <?= e(__('res.on', fmtDate($r['reserved_at']))) ?></p>
                <p class="muted small"><?= e(__('book.copy', $r['book_id'])) ?></p>
            </div>
            <form method="post" action="loans.php" class="inline-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="reservation_id" value="<?= $id ?>">
                <label for="due<?= $id ?>"><?= e(__('loan.due_label')) ?></label>
                <input id="due<?= $id ?>" name="due_date" type="date" required value="<?= $defaultDue ?>"
                       min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                <button type="submit" class="btn"><?= e(__('loan.record')) ?><span class="sr-only">: <?= e($r['title']) ?></span></button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
