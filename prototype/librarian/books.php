<?php
/**
 * Librarian: add, edit and delete books (one row = one copy).
 * Access: ROLE_LIBRARIAN only (other roles get "Forbidden Action").
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

Auth::requireRole(ROLE_LIBRARIAN);

$fields = ['title', 'author', 'isbn', 'publisher', 'publication_year', 'category', 'description'];
$edit   = is_string($_GET['edit'] ?? null) ? $_GET['edit'] : '';       // '', 'new' or a book_id
$bookId = intParam($_GET, 'edit');
$errors = [];
$old    = array_fill_keys($fields, '');

if ($bookId > 0) {
    $book = Book::find($bookId);
    if ($book === null) {
        flash('error', __('book.not_found'));
        redirect('books.php');
    }
    foreach ($fields as $field) {
        $old[$field] = (string) $book[$field];
    }
}

if (isValidPost('books.php')) {
    if (($_POST['action'] ?? '') === 'delete') {
        $ok = Book::delete(intParam($_POST, 'book_id'));
        flash($ok ? 'success' : 'error', __($ok ? 'book.deleted' : 'book.has_history'));
        redirect('books.php');
    }
    $v = new Validator($_POST);
    Book::validate($v);
    if ($v->passes()) {
        Book::save($v, $bookId > 0 ? $bookId : null);
        flash('success', __('book.saved'));
        redirect('books.php');
    }
    $errors = $v->errors();
    foreach ($fields as $field) {
        $old[$field] = $v->value($field);
    }
}

$showForm = $edit === 'new' || $bookId > 0;
$term     = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$books    = $showForm ? [] : Book::search($term);
// field => [input type, max length, validation rules]
$inputs = [
    'title'            => ['text', 255, 'required|max:255'],
    'author'           => ['text', 255, 'required|max:255'],
    'category'         => ['text', 100, 'max:100'],
    'publisher'        => ['text', 150, 'max:150'],
    'publication_year' => ['number', 4, 'max:4'],
    'isbn'             => ['text', 17, 'max:17'],
];

// Never refresh under the librarian's hands while the form is open.
$live       = !$showForm;
$pageTitle  = __('menu.manage_books');
$activeHref = 'librarian/books.php';
require APP_ROOT . '/includes/views/dashboard_top.php';
?>
<?= pageHead($pageTitle, __('menu.manage_books.desc'), $activeHref,
    $showForm ? '' : '<a class="btn" href="books.php?edit=new">' . e(__('book.add')) . '</a>') ?>
<?php if ($showForm): ?>
    <section class="sheet panel" aria-labelledby="form-title">
        <h2 id="form-title"><?= e(__($bookId > 0 ? 'book.edit' : 'book.add')) ?></h2>
        <?= errorSummary($errors) ?>
        <form method="post" action="books.php?edit=<?= $bookId > 0 ? $bookId : 'new' ?>" class="form form-grid" novalidate data-validate>
            <?= Csrf::field() ?>
            <?php foreach ($inputs as $name => [$type, $max, $rules]): ?>
                <?php $required = str_starts_with($rules, 'required'); ?>
                <div class="field">
                    <label for="<?= $name ?>"><?= e(__('book.' . $name)) ?><?= $required ? '' : ' <span class="muted">(' . e(__('form.optional')) . ')</span>' ?></label>
                    <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" maxlength="<?= $max ?>"
                           value="<?= e($old[$name]) ?>" aria-describedby="<?= $name ?>-error" data-rules="<?= $rules ?>"
                           aria-required="<?= $required ? 'true' : 'false' ?>"
                           <?= isset($errors[$name]) ? 'class="invalid" aria-invalid="true"' : '' ?>>
                    <?= fieldError($errors, $name) ?>
                </div>
            <?php endforeach; ?>
            <div class="field field-wide">
                <label for="description"><?= e(__('book.description')) ?> <span class="muted">(<?= e(__('form.optional')) ?>)</span></label>
                <textarea id="description" name="description" rows="4" maxlength="2000" aria-describedby="description-error"><?= e($old['description']) ?></textarea>
                <?= fieldError($errors, 'description') ?>
            </div>
            <div class="form-actions field-wide">
                <button type="submit" class="btn"><?= e(__('book.save')) ?></button>
                <a class="cancel" href="books.php"><?= e(__('form.cancel')) ?></a>
            </div>
        </form>
    </section>
<?php else: ?>
    <form method="get" action="books.php" class="search panel" role="search">
        <label for="q"><?= e(__('catalog.search')) ?></label>
        <div class="search-row">
            <input id="q" name="q" type="search" value="<?= e($term) ?>" maxlength="100">
            <button type="submit" class="btn btn-secondary"><?= e(__('catalog.submit')) ?></button>
        </div>
    </form>
    <p class="muted" role="status"><?= e(__('catalog.count', count($books))) ?></p>
    <?php if (!$books): ?>
        <?= emptyState(__('catalog.none'), 'books.php', __('catalog.clear')) ?>
    <?php endif; ?>
    <ul class="records">
        <?php foreach ($books as $book): ?>
            <li>
                <?= bookCover($book['title']) ?>
                <div class="record-main">
                    <h2><?= e($book['title']) ?></h2>
                    <p class="muted"><?= e(implode(' · ', array_filter([$book['author'], $book['publication_year'], $book['category']]))) ?></p>
                    <p><?= badge(__('avail.' . $book['availability']), $book['availability'] === 'available' ? 'ok' : 'neutral') ?> <span class="muted small"><?= e(__('book.copy', $book['book_id'])) ?></span></p>
                </div>
                <div class="actions">
                    <a class="btn btn-secondary" href="books.php?edit=<?= (int) $book['book_id'] ?>"><?= e(__('book.edit_short')) ?><span class="sr-only">: <?= e($book['title']) ?></span></a>
                    <form method="post" action="books.php" data-confirm="<?= e(__('book.confirm_delete', $book['title'])) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
                        <button type="submit" class="btn btn-danger"><?= e(__('book.delete')) ?><span class="sr-only">: <?= e($book['title']) ?></span></button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require APP_ROOT . '/includes/views/dashboard_bottom.php'; ?>
