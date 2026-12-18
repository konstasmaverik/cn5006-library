<?php
/**
 * Data synchronisation between members and librarians.
 *
 * The dashboard pages ask every few seconds for a "version" of the library
 * data (api/version.php). When it changes, the browser reloads only the
 * content of the page (assets/js/sync.js).
 */
final class Sync
{
    /**
     * Fingerprint of everything the dashboards show. Any insert, update or
     * delete in these tables changes it; so does a new day (overdue loans).
     *
     * @return string
     * @throws PDOException If the database cannot be read.
     */
    public static function version(): string
    {
        $tables = Database::query('CHECKSUM TABLE books, reservations, loans')->fetchAll();

        return md5(date('Y-m-d') . '|' . implode('|', array_column($tables, 'Checksum')));
    }
}
