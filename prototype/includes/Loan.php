<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Loan
 *
 * A librarian turns a reservation into a loan and later records the return.
 */
final class Loan
{
    /** Static-only class. */
    private function __construct()
    {
    }

    /**
     * Lend the reserved copy to the member who reserved it.
     *
     * @param int    $reservationId
     * @param int    $librarianId
     * @param string $dueDate       Y-m-d, today or later.
     * @return bool False if the reservation is no longer active.
     */
    public static function createFromReservation(int $reservationId, int $librarianId, string $dueDate): bool
    {
        return Database::transaction(function () use ($reservationId, $librarianId, $dueDate): bool {
            $res = Database::fetchOne(
                "SELECT book_id, member_id FROM reservations
                 WHERE reservation_id = ? AND status = 'active' FOR UPDATE",
                [$reservationId]
            );
            if ($res === null) {
                return false;
            }
            Database::query("UPDATE reservations SET status = 'fulfilled' WHERE reservation_id = ?", [$reservationId]);
            Database::query(
                'INSERT INTO loans (book_id, member_id, librarian_id, reservation_id, loan_date, due_date)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$res['book_id'], $res['member_id'], $librarianId, $reservationId, date('Y-m-d'), $dueDate]
            );
            return true;
        });
    }

    /**
     * Is the string a real date between today and one year from now?
     *
     * @param string $date Y-m-d
     * @return bool
     */
    public static function isValidDueDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date
            && $date >= date('Y-m-d') && $date <= date('Y-m-d', strtotime('+1 year'));
    }

    /**
     * Record the return of a book. The copy becomes available again at once.
     *
     * @param int $loanId
     * @return bool True if an open loan was closed.
     */
    public static function markReturned(int $loanId): bool
    {
        return Database::query(
            'UPDATE loans SET return_date = ? WHERE loan_id = ? AND return_date IS NULL',
            [date('Y-m-d'), $loanId]
        )->rowCount() === 1;
    }

    /**
     * Loans with book and member details.
     *
     * @param bool     $returned False = open loans, true = returned ones.
     * @param int|null $memberId Limit to one member.
     * @return array<int,array<string,mixed>>
     */
    public static function listing(bool $returned, ?int $memberId = null): array
    {
        $sql = 'SELECT l.*, b.title, b.author, u.username FROM loans l
                JOIN books b ON b.book_id = l.book_id
                JOIN users u ON u.user_id = l.member_id
                WHERE l.return_date IS ' . ($returned ? 'NOT NULL' : 'NULL');
        $params = [];
        if ($memberId !== null) {
            $sql .= ' AND l.member_id = ?';
            $params[] = $memberId;
        }
        $sql .= $returned ? ' ORDER BY l.return_date DESC, l.loan_id DESC' : ' ORDER BY l.due_date, l.loan_id';
        return Database::query($sql, $params)->fetchAll();
    }
}
