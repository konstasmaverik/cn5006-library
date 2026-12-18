<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Csrf
 *
 * Protects POST forms against Cross-Site Request Forgery with a
 * per-session random token.
 */
final class Csrf
{
    private const KEY = 'csrf_token';

    /**
     * Return the session token, generating it on first use.
     *
     * @return string
     */
    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    /**
     * Hidden input to place inside every POST form.
     *
     * @return string HTML
     */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    /**
     * Check the token sent with the current POST request.
     *
     * @return bool True when the token is present and matches.
     */
    public static function verify(): bool
    {
        $sent = $_POST[self::KEY] ?? '';
        return is_string($sent) && !empty($_SESSION[self::KEY]) && hash_equals($_SESSION[self::KEY], $sent);
    }
}
