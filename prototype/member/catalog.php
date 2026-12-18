<?php
/**
 * Member: book catalogue and new reservations.
 * Access: ROLE_MEMBER only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_MEMBER);

$term = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$onlyAvailable = ($_GET['available'] ?? '') === '1';
$self = 'catalog.php?' . http_build_query(['q' => $term, 'available' => $onlyAvailable ? '1' : '0']);

if (isValidPost($self)) {
    $reason = Reservation::create(intParam($_POST, 'book_id'), (int) Auth::id());
    flash($reason === '' ? 'success' : 'error', __($reason === '' ? 'res.created' : $reason, MAX_BOOKS_PER_MEMBER));
    redirect($self);
}

$books = Book::search($term, $onlyAvailable);

$pageTitle  = __('menu.catalog');
$activeHref = 'member/catalog.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.catalog.desc'), $activeHref) ?>
<form method="get" action="catalog.php" class="search panel" role="search">
    <label for="q"><?= e(__('catalog.search')) ?></label>
    <div class="search-row">
        <input id="q" name="q" type="search" value="<?= e($term) ?>" maxlength="100">
        <button type="submit" class="btn"><?= e(__('catalog.submit')) ?></button>
    </div>
    <label class="check"><input type="checkbox" name="available" value="1" <?= $onlyAvailable ? 'checked' : '' ?>>
        <?= e(__('catalog.only_available')) ?></label>
</form>

<p class="muted" role="status"><?= e(__('catalog.count', count($books))) ?></p>
<?php if (!$books): ?>
    <?= emptyState(__('catalog.none'), 'catalog.php', __('catalog.clear')) ?>
<?php endif; ?>
<ul class="records">
    <?php foreach ($books as $book): ?>
        <?php $free = $book['availability'] === 'available'; ?>
        <li>
            <?= bookCover($book['title']) ?>
            <div class="record-main">
                <h2><?= e($book['title']) ?></h2>
                <p class="muted"><?= e(implode(' · ', array_filter([$book['author'], $book['publication_year'], $book['category']]))) ?></p>
                <p><?= badge(__('avail.' . $book['availability']), $free ? 'ok' : 'neutral') ?></p>
                <?php if ($book['description'] || $book['isbn']): ?>
                    <details>
                        <summary><?= e(__('catalog.details')) ?></summary>
                        <p><?= e($book['description']) ?></p>
                        <p class="muted"><?= e(implode(' · ', array_filter([$book['publisher'], $book['isbn'] ? 'ISBN ' . $book['isbn'] : null]))) ?></p>
                    </details>
                <?php endif; ?>
            </div>
            <?php if ($free): ?>
                <form method="post" action="<?= e($self) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
                    <button type="submit" class="btn"><?= e(__('catalog.reserve')) ?><span class="sr-only">: <?= e($book['title']) ?></span></button>
                </form>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
