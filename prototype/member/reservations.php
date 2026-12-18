<?php
/**
 * Member: own reservations and cancelling them.
 * Access: ROLE_MEMBER only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_MEMBER);

if (isValidPost('reservations.php')) {
    $ok = Reservation::cancel(intParam($_POST, 'reservation_id'), (int) Auth::id());
    flash($ok ? 'success' : 'error', __($ok ? 'res.cancelled' : 'res.not_active'));
    redirect('reservations.php');
}

$reservations = Reservation::forMember((int) Auth::id());

$pageTitle  = __('menu.my_reservations');
$activeHref = 'member/reservations.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.my_reservations.desc'), $activeHref) ?>
<?php if (!$reservations): ?>
    <?= emptyState(__('res.none'), 'catalog.php', __('res.browse')) ?>
<?php endif; ?>
<ul class="records">
    <?php foreach ($reservations as $r): ?>
        <li>
            <?= bookCover($r['title']) ?>
            <div class="record-main">
                <h2><?= e($r['title']) ?></h2>
                <p class="muted"><?= e($r['author']) ?> · <?= e(__('res.on', fmtDate($r['reserved_at']))) ?></p>
                <p><?= badge(__('res.status.' . $r['status']), $r['status'] === 'active' ? 'ok' : 'neutral') ?></p>
            </div>
            <?php if ($r['status'] === 'active'): ?>
                <form method="post" action="reservations.php">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int) $r['reservation_id'] ?>">
                    <button type="submit" class="btn btn-secondary"><?= e(__('res.cancel')) ?><span class="sr-only">: <?= e($r['title']) ?></span></button>
                </form>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
