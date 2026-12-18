<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Database
 *
 * Provides a single shared PDO connection (Singleton pattern).
 * All queries in the application use prepared statements through it.
 */
final class Database
{
    /** @var PDO|null The shared connection, created on first use. */
    private static ?PDO $pdo = null;

    /** Static-only class. */
    private function __construct()
    {
    }

    /**
     * Return the shared PDO connection, creating it if needed.
     *
     * @return PDO
     * @throws PDOException If the connection fails.
     */
    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /**
     * Prepare and execute a query with bound parameters.
     *
     * @param string $sql    SQL with named (:name) or positional (?) placeholders.
     * @param array  $params Values to bind.
     * @return PDOStatement The executed statement.
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Run a callback inside a transaction: commit if it returns, roll back
     * if it throws.
     *
     * @param callable $work
     * @return mixed Whatever the callback returns.
     * @throws Throwable
     */
    public static function transaction(callable $work): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Fetch a single row or null when nothing matches.
     *
     * @param string $sql
     * @param array  $params
     * @return array|null
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }
}
