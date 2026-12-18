<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Book
 *
 * The catalogue. One row of `books` is one physical copy. Availability is
 * never stored: it is read from the view v_book_availability, so members
 * and librarians always see the current state of the database.
 */
final class Book
{
    /** Static-only class. */
    private function __construct()
    {
    }

    /**
     * Search the catalogue.
     *
     * @param string $term          Part of a title, author, category or ISBN.
     * @param bool   $onlyAvailable Return only copies that can be reserved.
     * @return array<int,array<string,mixed>> Books with an `availability` column.
     */
    public static function search(string $term = '', bool $onlyAvailable = false): array
    {
        $sql = 'SELECT b.*, v.availability FROM books b
                JOIN v_book_availability v ON v.book_id = b.book_id WHERE 1 = 1';
        $params = [];
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $sql .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.category LIKE ? OR b.isbn LIKE ?)';
            $params = [$like, $like, $like, $like];
        }
        $books = Database::query($sql . ' ORDER BY b.title, b.book_id', $params)->fetchAll();
        // Filtered here, not in SQL: the view's text collation depends on how
        // the export was imported, so comparing it in a query is not portable.
        if ($onlyAvailable) {
            $books = array_values(array_filter($books, static fn($b) => $b['availability'] === 'available'));
        }
        return $books;
    }

    /**
     * @return array{total:int,available:int} Number of copies.
     */
    public static function counts(): array
    {
        return ['total' => count(self::search()), 'available' => count(self::search('', true))];
    }

    /**
     * @param int $bookId
     * @return array<string,mixed>|null
     */
    public static function find(int $bookId): ?array
    {
        return Database::fetchOne('SELECT * FROM books WHERE book_id = ?', [$bookId]);
    }

    /**
     * Validate the book form.
     *
     * @param Validator $v
     * @return void Errors are collected in the validator.
     */
    public static function validate(Validator $v): void
    {
        $v->required('title')->max('title', 255);
        $v->required('author')->max('author', 255);
        $v->max('isbn', 17)->pattern('isbn', '/^[0-9Xx-]{10,17}$/', 'val.isbn');
        $v->max('publisher', 150)->max('category', 100)->max('description', 2000);
        $year = $v->value('publication_year');
        if ($year !== '' && (!ctype_digit($year) || (int) $year < 1450 || (int) $year > (int) date('Y'))) {
            $v->addError('publication_year', __('val.year', (int) date('Y')));
        }
    }

    /**
     * Insert a new copy, or update an existing one.
     *
     * @param Validator $v      Already validated input.
     * @param int|null  $bookId Null to insert.
     * @return void
     */
    public static function save(Validator $v, ?int $bookId = null): void
    {
        $values = [];
        foreach (['title', 'author', 'isbn', 'publisher', 'publication_year', 'category', 'description'] as $field) {
            $values[] = $v->value($field) === '' ? null : $v->value($field);
        }
        if ($bookId === null) {
            Database::query(
                'INSERT INTO books (title, author, isbn, publisher, publication_year, category, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                $values
            );
            return;
        }
        $values[] = $bookId;
        Database::query(
            'UPDATE books SET title = ?, author = ?, isbn = ?, publisher = ?, publication_year = ?,
             category = ?, description = ? WHERE book_id = ?',
            $values
        );
    }

    /**
     * Delete a copy. A copy that appears in reservations or loans is kept,
     * so that the history stays complete (foreign keys with RESTRICT).
     *
     * @param int $bookId
     * @return bool False when the copy has history and cannot be deleted.
     */
    public static function delete(int $bookId): bool
    {
        try {
            Database::query('DELETE FROM books WHERE book_id = ?', [$bookId]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }
}
