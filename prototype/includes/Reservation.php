<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Reservation
 *
 * A member reserves one copy. A copy with an active reservation or an open
 * loan cannot be reserved again.
 */
final class Reservation
{
    /** Static-only class. */
    private function __construct()
    {
    }

    /**
     * Reserve a copy for a member. The rows are locked inside a transaction,
     * so two people pressing the button together cannot both succeed.
     *
     * @param int $bookId
     * @param int $memberId
     * @return string '' on success, otherwise a translation key with the reason.
     */
    public static function create(int $bookId, int $memberId): string
    {
        try {
            return Database::transaction(function () use ($bookId, $memberId): string {
                Database::query('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE', [$memberId]);
                if (Database::fetchOne('SELECT 1 FROM books WHERE book_id = ? FOR UPDATE', [$bookId]) === null) {
                    return 'book.not_found';
                }
                $taken = Database::fetchOne(
                    'SELECT 1 FROM reservations WHERE active_book_id = ?
                     UNION ALL SELECT 1 FROM loans WHERE active_book_id = ? LIMIT 1',
                    [$bookId, $bookId]
                );
                if ($taken !== null) {
                    return 'res.unavailable';
                }
                if (self::booksHeld($memberId) >= MAX_BOOKS_PER_MEMBER) {
                    return 'res.limit';
                }
                Database::query('INSERT INTO reservations (book_id, member_id) VALUES (?, ?)', [$bookId, $memberId]);
                return '';
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {          // unique index on the active copy
                return 'res.unavailable';
            }
            throw $e;
        }
    }

    /**
     * How many books a member currently holds (reserved or borrowed).
     *
     * @param int $memberId
     * @return int
     */
    public static function booksHeld(int $memberId): int
    {
        $row = Database::fetchOne(
            "SELECT (SELECT COUNT(*) FROM reservations WHERE member_id = ? AND status = 'active')
                  + (SELECT COUNT(*) FROM loans WHERE member_id = ? AND return_date IS NULL) AS held",
            [$memberId, $memberId]
        );
        return (int) $row['held'];
    }

    /**
     * Cancel an active reservation. Only its owner can cancel it.
     *
     * @param int $reservationId
     * @param int $memberId
     * @return bool True if a reservation was cancelled.
     */
    public static function cancel(int $reservationId, int $memberId): bool
    {
        return Database::query(
            "UPDATE reservations SET status = 'cancelled'
             WHERE reservation_id = ? AND member_id = ? AND status = 'active'",
            [$reservationId, $memberId]
        )->rowCount() === 1;
    }

    /**
     * @param int $memberId
     * @return array<int,array<string,mixed>> All reservations of a member, newest first.
     */
    public static function forMember(int $memberId): array
    {
        return Database::query(
            'SELECT r.*, b.title, b.author FROM reservations r JOIN books b ON b.book_id = r.book_id
             WHERE r.member_id = ? ORDER BY r.reserved_at DESC, r.reservation_id DESC',
            [$memberId]
        )->fetchAll();
    }

    /**
     * @return array<int,array<string,mixed>> Active reservations of all members, oldest first.
     */
    public static function active(): array
    {
        return Database::query(
            "SELECT r.*, b.title, b.author, u.username, u.email
             FROM reservations r
             JOIN books b ON b.book_id = r.book_id
             JOIN users u ON u.user_id = r.member_id
             WHERE r.status = 'active' ORDER BY b.title, r.reserved_at"
        )->fetchAll();
    }
}
