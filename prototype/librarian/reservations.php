<?php
/**
 * Librarian: active reservations of all members.
 * Access: ROLE_LIBRARIAN only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_LIBRARIAN);

$reservations = Reservation::active();

$pageTitle  = __('menu.reservations');
$activeHref = 'librarian/reservations.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.reservations.desc'), $activeHref) ?>
<?php if (!$reservations): ?>
    <?= emptyState(__('res.none_active')) ?>
<?php endif; ?>
<ul class="records">
    <?php foreach ($reservations as $r): ?>
        <li>
            <?= bookCover($r['title']) ?>
            <div class="record-main">
                <h2><?= e($r['title']) ?></h2>
                <p class="muted"><?= e($r['author']) ?> · <?= e(__('book.copy', $r['book_id'])) ?></p>
                <p><?= e($r['username']) ?> <span class="muted small">(<?= e($r['email']) ?>)</span> · <?= e(__('res.on', fmtDate($r['reserved_at']))) ?></p>
            </div>
            <a class="btn btn-secondary" href="loans.php#r<?= (int) $r['reservation_id'] ?>"><?= e(__('loan.go')) ?><span class="sr-only">: <?= e($r['title']) ?></span></a>
        </li>
    <?php endforeach; ?>
</ul>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
