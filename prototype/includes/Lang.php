<?php
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Class Lang
 *
 * Very small internationalisation helper (Greek / English).
 * The active language is chosen with ?lang=el|en and remembered in the
 * session and in a cookie. Strings live in /lang/{code}.php.
 */
final class Lang
{
    /** Supported language codes. */
    public const SUPPORTED = ['el', 'en'];

    /** @var string Active language code. */
    private static string $current = DEFAULT_LANG;

    /** @var array<string,string> Loaded translation table. */
    private static array $strings = [];

    /**
     * Detect the language (query string > session > cookie > default)
     * and load its string table.
     *
     * @return void
     */
    public static function init(): void
    {
        $requested = $_GET['lang'] ?? $_SESSION['lang'] ?? $_COOKIE['lang'] ?? DEFAULT_LANG;
        self::$current = in_array($requested, self::SUPPORTED, true) ? $requested : DEFAULT_LANG;

        if (isset($_GET['lang']) && $_GET['lang'] === self::$current) {
            $_SESSION['lang'] = self::$current;
            setcookie('lang', self::$current, [
                'expires'  => time() + 60 * 60 * 24 * 365,
                'path'     => '/',
                'samesite' => 'Lax',
            ]);
        }

        self::$strings = require APP_ROOT . '/lang/' . self::$current . '.php';
    }

    /**
     * Return the active language code.
     *
     * @return string
     */
    public static function current(): string
    {
        return self::$current;
    }

    /**
     * Translate a key. Extra arguments are inserted with sprintf().
     * Unknown keys are returned unchanged so missing strings are visible.
     *
     * @param string $key  Translation key, e.g. "login.title".
     * @param mixed  ...$args Values for sprintf placeholders.
     * @return string
     */
    public static function t(string $key, mixed ...$args): string
    {
        $text = self::$strings[$key] ?? $key;
        return $args ? vsprintf($text, $args) : $text;
    }

    /**
     * Return all strings whose key starts with a prefix
     * (used to pass validation messages to JavaScript).
     *
     * @param string $prefix
     * @return array<string,string>
     */
    public static function group(string $prefix): array
    {
        $out = [];
        foreach (self::$strings as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $out[substr($key, strlen($prefix))] = $value;
            }
        }
        return $out;
    }

    /**
     * Build a link to the current page in another language,
     * keeping the rest of the query string.
     *
     * @param string $code Target language code.
     * @return string
     */
    public static function switchUrl(string $code): string
    {
        $query = array_merge($_GET, ['lang' => $code]);
        return '?' . http_build_query($query);
    }
}
