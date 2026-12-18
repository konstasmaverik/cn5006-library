<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Auth
 *
 * Registration, login/logout and Role-Based Access Control (RBAC).
 *
 * After a successful login the session holds:
 *   $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role_id']
 */
final class Auth
{
    /** Static-only class. */
    private function __construct()
    {
    }

    /* ================================================================ *
     *  Registration
     * ================================================================ */

    /**
     * Check the registration code for the chosen role (see REGISTRATION_CODES).
     *
     * @param int    $roleId Selected role.
     * @param string $code   Code typed by the user.
     * @return bool
     */
    public static function isValidRegistrationCode(int $roleId, string $code): bool
    {
        return isset(REGISTRATION_CODES[$roleId]) && hash_equals(REGISTRATION_CODES[$roleId], $code);
    }

    /**
     * Is the username already taken?
     *
     * @param string $username
     * @return bool
     */
    public static function usernameExists(string $username): bool
    {
        return Database::fetchOne('SELECT 1 FROM users WHERE username = ?', [$username]) !== null;
    }

    /**
     * Is the e-mail already registered?
     *
     * @param string $email
     * @return bool
     */
    public static function emailExists(string $email): bool
    {
        return Database::fetchOne('SELECT 1 FROM users WHERE email = ?', [$email]) !== null;
    }

    /**
     * Create a new user. The password is stored only as a hash.
     *
     * @param string $username
     * @param string $email
     * @param string $password Plain password (hashed here).
     * @param int    $roleId   ROLE_MEMBER or ROLE_LIBRARIAN.
     * @return int The new user_id.
     */
    public static function register(string $username, string $email, string $password, int $roleId): int
    {
        Database::query(
            'INSERT INTO users (username, email, password_hash, role_id) VALUES (?, ?, ?, ?)',
            [$username, $email, password_hash($password, PASSWORD_DEFAULT), $roleId]
        );
        return (int) Database::connection()->lastInsertId();
    }

    /* ================================================================ *
     *  Login / logout
     * ================================================================ */

    /**
     * Verify e-mail + password and, on success, start the user session.
     *
     * @param string $email
     * @param string $password
     * @return bool True on successful login.
     */
    public static function attempt(string $email, string $password): bool
    {
        $user = Database::fetchOne(
            'SELECT user_id, username, password_hash, role_id FROM users WHERE email = ?',
            [$email]
        );

        if ($user === null || self::lockedSeconds($email) > 0) {
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            self::recordFailure((int) $user['user_id']);
            return false;
        }
        Database::query('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE user_id = ?',
            [$user['user_id']]);

        // Upgrade the hash transparently if PHP's default algorithm changed.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::query('UPDATE users SET password_hash = ? WHERE user_id = ?',
                [password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
        }

        // New session id prevents session-fixation attacks.
        session_regenerate_id(true);
        $_SESSION['user_id']  = (int) $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role_id']  = (int) $user['role_id'];

        return true;
    }

    /**
     * Seconds this account must still wait after too many wrong passwords.
     *
     * @param string $email
     * @return int 0 when logging in is allowed.
     */
    public static function lockedSeconds(string $email): int
    {
        $row = Database::fetchOne(
            'SELECT TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS wait FROM users WHERE email = ?',
            [$email]
        );

        return max(0, (int) ($row['wait'] ?? 0));
    }

    /**
     * Count a wrong password and lock the account for a while at the limit.
     * MySQL assigns left to right, so locked_until is decided before the
     * counter is reset.
     *
     * @param int $userId
     * @return void
     */
    private static function recordFailure(int $userId): void
    {
        $max     = LOGIN_MAX_FAILURES;
        $seconds = LOGIN_LOCK_SECONDS;
        Database::query(
            "UPDATE users SET
                locked_until  = IF(failed_logins + 1 >= $max, NOW() + INTERVAL $seconds SECOND, locked_until),
                failed_logins = IF(failed_logins + 1 >= $max, 0, failed_logins + 1)
             WHERE user_id = ?",
            [$userId]
        );
    }

    /**
     * Destroy the session completely (data, cookie and server file).
     * The chosen language is kept so the public page stays in it.
     *
     * @return void
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'],
            ]);
        }

        session_destroy();
    }

    /* ================================================================ *
     *  Current user
     * ================================================================ */

    /** Is somebody logged in? */
    public static function check(): bool
    {
        return isset($_SESSION['user_id'], $_SESSION['role_id']);
    }

    /** Logged-in user's id or null. */
    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    /** Logged-in user's username or null. */
    public static function username(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    /** Logged-in user's role id or null. */
    public static function roleId(): ?int
    {
        return $_SESSION['role_id'] ?? null;
    }

    /**
     * Does the logged-in user have the given role?
     *
     * @param int $roleId
     * @return bool
     */
    public static function hasRole(int $roleId): bool
    {
        return self::roleId() === $roleId;
    }

    /**
     * Translation key of a role's name (e.g. "role.member").
     *
     * @param int|null $roleId Defaults to the current user's role.
     * @return string
     */
    public static function roleKey(?int $roleId = null): string
    {
        return ($roleId ?? self::roleId()) === ROLE_LIBRARIAN ? 'role.librarian' : 'role.member';
    }

    /* ================================================================ *
     *  Access control
     * ================================================================ */

    /**
     * Protect a page: visitors without an active session are sent to the
     * login page (the requested URL is remembered for after the login).
     *
     * @return void
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? null;
            flash('info', Lang::t('auth.login_required'));
            redirect(BASE . 'login.php');
        }
    }

    /**
     * Protect a page for one role (RBAC). Not logged in → login page;
     * logged in with another role → 403 "Forbidden Action".
     *
     * @param int $roleId Role allowed to view the page.
     * @return void
     */
    public static function requireRole(int $roleId): void
    {
        self::requireLogin();
        if (!self::hasRole($roleId)) {
            self::forbidden();
        }
    }

    /**
     * Send HTTP 403 and show the "Forbidden Action" page, then stop.
     *
     * @return never
     */
    public static function forbidden(): never
    {
        http_response_code(403);
        $pageTitle = Lang::t('forbidden.title');
        require APP_ROOT . '/includes/views/forbidden.php';
        exit;
    }

    /**
     * Pop the URL saved by requireLogin(), accepting only local paths.
     *
     * @param string $fallback
     * @return string
     */
    public static function pullIntendedUrl(string $fallback): string
    {
        $url = $_SESSION['intended'] ?? '';
        unset($_SESSION['intended']);
        return (is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//')) ? $url : $fallback;
    }
}
