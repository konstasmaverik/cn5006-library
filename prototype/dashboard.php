<?php
/**
 * Common dashboard for members and librarians.
 * Only logged-in users may enter. It greets the user, shows live numbers
 * for each section of their role (summary cards) and the things that need
 * attention: the next books to return (member) or overdue loans (librarian).
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

Auth::requireLogin();

$pageTitle  = __('dash.title');
$activeHref = 'dashboard.php';
$today      = date('Y-m-d');
$copies     = Book::counts();
$isOverdue  = static fn (array $loan): bool => $loan['due_date'] < $today;

// One card per section: [menu link, number, label, extra line, is it a warning?]
if (Auth::hasRole(ROLE_LIBRARIAN)) {
    $waiting = Reservation::active();
    $open    = Loan::listing(false);
    $late    = array_values(array_filter($open, $isOverdue));
    $cards   = [
        ['librarian/books.php',        $copies['available'], __('dash.stat.available'), __('dash.stat.of', $copies['total']), false],
        ['librarian/reservations.php', count($waiting),      __('dash.stat.waiting'),   '', false],
        ['librarian/returns.php',      count($open),         __('dash.stat.open_loans'), '', false],
        ['librarian/returns.php',      count($late),         __('dash.stat.overdue'),   '', count($late) > 0],
    ];
} else {
    $me     = (int) Auth::id();
    $mine   = array_filter(Reservation::forMember($me), static fn ($r) => $r['status'] === 'active');
    $open   = Loan::listing(false, $me);
    $late   = array_values(array_filter($open, $isOverdue));
    $held   = count($mine) + count($open);
    $cards  = [
        ['member/catalog.php',      $copies['available'], __('dash.stat.available'), __('dash.stat.of', $copies['total']), false],
        ['member/reservations.php', count($mine),         __('dash.stat.my_res'),    '', false],
        ['member/loans.php',        count($open),         __('dash.stat.my_loans'),  $late ? __('dash.stat.late_some', count($late)) : '', count($late) > 0],
        ['member/history.php',      count(Loan::listing(true, $me)), __('dash.stat.history'), '', false],
    ];
}
$menuIcons = array_column(dashboardMenu((int) Auth::roleId()), 'icon', 'href');
$greeting  = (int) date('G') < 13 ? 'dash.morning' : 'dash.evening';

require __DIR__ . '/includes/views/dashboard_top.php';
?>
<section class="welcome" aria-labelledby="welcome-title">
    <div>
        <p class="welcome-role"><?= e(__(Auth::roleKey())) ?> · <?= fmtDate($today) ?></p>
        <h1 id="welcome-title"><?= e(__($greeting, Auth::username())) ?></h1>
        <p><?= openBadge() ?></p>
    </div>
    <?php if (Auth::hasRole(ROLE_LIBRARIAN)): ?>
        <a class="btn" href="librarian/books.php?edit=new"><?= e(__('book.add')) ?></a>
    <?php else: ?>
        <a class="btn" href="member/catalog.php?available=1"><?= e(__('dash.find_book')) ?></a>
    <?php endif; ?>
</section>

<h2 class="sr-only"><?= e(__('dash.summary')) ?></h2>
<ul class="stats">
    <?php foreach ($cards as [$href, $number, $label, $extra, $warn]): ?>
        <li>
            <a class="stat<?= $warn ? ' stat-warn' : '' ?>" href="<?= e($href) ?>">
                <span class="page-icon"><?= icon($warn ? 'alert' : ($menuIcons[$href] ?? 'book')) ?></span>
                <span class="stat-number"><?= (int) $number ?></span>
                <span class="stat-label"><?= e($label) ?></span>
                <?php if ($extra !== ''): ?><span class="stat-extra"><?= e($extra) ?></span><?php endif; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if (Auth::hasRole(ROLE_MEMBER)): ?>
    <section class="panel" aria-labelledby="limit-title">
        <h2 id="limit-title"><?= e(__('dash.limit_title')) ?></h2>
        <p><?= e(__('dash.limit', $held, MAX_BOOKS_PER_MEMBER)) ?></p>
        <div class="meter" role="img" aria-label="<?= e(__('dash.limit', $held, MAX_BOOKS_PER_MEMBER)) ?>">
            <span style="width: <?= (int) round(min($held, MAX_BOOKS_PER_MEMBER) / MAX_BOOKS_PER_MEMBER * 100) ?>%"></span>
        </div>
    </section>

    <section class="panel" aria-labelledby="next-title">
        <div class="panel-head">
            <h2 id="next-title"><?= e(__('dash.next_due')) ?></h2>
            <?php if ($open): ?><a href="member/loans.php"><?= e(__('dash.see_all')) ?></a><?php endif; ?>
        </div>
        <?php if (!$open): ?>
            <?= emptyState(__('loan.none'), 'member/catalog.php', __('res.browse')) ?>
        <?php else: ?>
            <ul class="records compact">
                <?php foreach (array_slice($open, 0, 3) as $l): ?>
                    <li>
                        <?= bookCover($l['title']) ?>
                        <div class="record-main">
                            <h3><?= e($l['title']) ?></h3>
                            <p class="muted"><?= e($l['author']) ?></p>
                            <p><?= dueText($l['due_date']) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="panels">
        <section class="panel" aria-labelledby="late-title">
            <div class="panel-head">
                <h2 id="late-title"><?= e(__('dash.overdue_title')) ?></h2>
                <?php if ($late): ?><a href="librarian/returns.php"><?= e(__('dash.see_all')) ?></a><?php endif; ?>
            </div>
            <?php if (!$late): ?>
                <p class="all-good"><?= icon('check') ?> <?= e(__('dash.no_overdue')) ?></p>
            <?php else: ?>
                <ul class="records compact">
                    <?php foreach (array_slice($late, 0, 4) as $l): ?>
                        <li>
                            <?= bookCover($l['title']) ?>
                            <div class="record-main">
                                <h3><?= e($l['title']) ?></h3>
                                <p class="muted"><?= e($l['username']) ?></p>
                                <p><?= dueText($l['due_date']) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="panel" aria-labelledby="res-title">
            <div class="panel-head">
                <h2 id="res-title"><?= e(__('dash.latest_res')) ?></h2>
                <?php if ($waiting): ?><a href="librarian/loans.php"><?= e(__('dash.see_all')) ?></a><?php endif; ?>
            </div>
            <?php if (!$waiting): ?>
                <p class="all-good"><?= icon('check') ?> <?= e(__('res.none_active')) ?></p>
            <?php else: ?>
                <ul class="records compact">
                    <?php foreach (array_slice($waiting, 0, 4) as $r): ?>
                        <li>
                            <?= bookCover($r['title']) ?>
                            <div class="record-main">
                                <h3><?= e($r['title']) ?></h3>
                                <p class="muted"><?= e($r['username']) ?> · <?= e(__('res.on', fmtDate($r['reserved_at']))) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/views/dashboard_bottom.php'; ?>
