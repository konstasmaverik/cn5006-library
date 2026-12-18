<?php
/**
 * Small global helper functions used by pages and views.
 */
declare(strict_types=1);

defined('APP_ROOT') || exit;

/**
 * Escape a value for safe HTML output (prevents XSS).
 *
 * @param string|int|null $value
 * @return string
 */
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Shortcut for Lang::t().
 *
 * @param string $key
 * @param mixed  ...$args
 * @return string
 */
function __(string $key, mixed ...$args): string
{
    return Lang::t($key, ...$args);
}

/**
 * Redirect to a URL and stop the script.
 *
 * @param string $url
 * @return never
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Store a one-time message shown on the next page load.
 *
 * @param string $type    success | error | info
 * @param string $message
 * @return void
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Return and clear all pending flash messages.
 *
 * @return array<int,array{type:string,message:string}>
 */
function pullFlashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Is the request a POST?
 *
 * @return bool
 */
function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Write an exception to the application log.
 *
 * @param Throwable $e
 * @return void
 */
function logError(Throwable $e): void
{
    error_log(sprintf('[%s] %s in %s:%d', date('c'), $e->getMessage(), $e->getFile(), $e->getLine()));
}

/**
 * Render the error message of a form field (if any).
 *
 * @param array<string,string> $errors
 * @param string $field
 * @return string HTML
 */
function fieldError(array $errors, string $field): string
{
    $msg = $errors[$field] ?? '';
    return '<p class="field-error" id="' . e($field) . '-error" aria-live="polite">' . e($msg) . '</p>';
}

/**
 * Error summary box shown above a form after a failed submit
 * (GOV.UK pattern): a heading and one link per invalid field.
 *
 * @param array<string,string> $errors Field => message.
 * @return string HTML, or '' when there are no field errors.
 */
function errorSummary(array $errors): string
{
    $items = '';
    foreach ($errors as $field => $msg) {
        $items .= $field === 'form'
            ? '<li>' . e($msg) . '</li>'
            : '<li><a href="#' . e($field) . '">' . e($msg) . '</a></li>';
    }
    if ($items === '') {
        return '';
    }
    return '<div class="error-summary" role="alert" tabindex="-1" aria-labelledby="error-summary-title">'
        . '<h2 id="error-summary-title">' . e(__('form.error_summary')) . '</h2>'
        . '<ul>' . $items . '</ul></div>';
}

/**
 * Inline SVG icon from a small built-in set (keeps pages free of icon fonts).
 *
 * @param string $name
 * @return string SVG markup
 */
function icon(string $name): string
{
    $paths = [
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
        'book'     => '<path d="M4 4h6a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H4z"/><path d="M20 4h-6a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h7z"/>',
        'bookmark' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'history'  => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 8v4l3 2"/>',
        'plus'     => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M12 8v8M8 12h8"/>',
        'handout'  => '<path d="M4 12h11"/><path d="M11 8l4 4-4 4"/><path d="M19 4v16"/>',
        'return'   => '<path d="M20 12H9"/><path d="M13 8l-4 4 4 4"/><path d="M5 4v16"/>',
        'logout'   => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'lamp'     => '<path d="M8 3h8l3 8H5z"/><path d="M12 11v8M8 21h8"/>',
        'balloon'  => '<path d="M12 15c-3.5 0-6-3-6-6.5a6 6 0 0 1 12 0c0 3.5-2.5 6.5-6 6.5z"/><path d="M11 15l-1 2h4l-1-2 M12 17c0 2-2 2.5-1 5"/>',
        'check'    => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>',
        'lock'     => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'pin'      => '<path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'phone'    => '<path d="M5 3h4l2 5-3 2a11 11 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'wifi'     => '<path d="M2 9a15 15 0 0 1 20 0"/><path d="M5.5 12.5a10 10 0 0 1 13 0"/><path d="M9 16a5 5 0 0 1 6 0"/><circle cx="12" cy="19.5" r="1"/>',
        'alert'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
        . ($paths[$name] ?? '') . '</svg>';
}

/**
 * Dashboard menu for a role. Each item: translation key, path, icon.
 * Pages for Part B already exist as placeholders.
 *
 * @param int $roleId
 * @return array<int,array{key:string,href:string,icon:string}>
 */
function dashboardMenu(int $roleId): array
{
    $common = [['key' => 'menu.overview', 'href' => 'dashboard.php', 'icon' => 'home']];

    $byRole = [
        ROLE_MEMBER => [
            ['key' => 'menu.catalog',         'href' => 'member/catalog.php',      'icon' => 'book'],
            ['key' => 'menu.my_reservations', 'href' => 'member/reservations.php', 'icon' => 'bookmark'],
            ['key' => 'menu.my_loans',        'href' => 'member/loans.php',        'icon' => 'clock'],
            ['key' => 'menu.history',         'href' => 'member/history.php',      'icon' => 'history'],
        ],
        ROLE_LIBRARIAN => [
            ['key' => 'menu.manage_books', 'href' => 'librarian/books.php',        'icon' => 'plus'],
            ['key' => 'menu.reservations', 'href' => 'librarian/reservations.php', 'icon' => 'bookmark'],
            ['key' => 'menu.new_loan',     'href' => 'librarian/loans.php',        'icon' => 'handout'],
            ['key' => 'menu.returns',      'href' => 'librarian/returns.php',      'icon' => 'return'],
        ],
    ];

    return array_merge($common, $byRole[$roleId] ?? []);
}

/**
 * URL of a file in assets/ with its last-change time added
 * (e.g. "assets/css/style.css?v=1765370000"), so browsers download
 * the new version after every change instead of using an old cached copy.
 *
 * @param string $path Path inside the app, e.g. "assets/css/style.css".
 * @return string
 */
function asset(string $path): string
{
    $time = @filemtime(APP_ROOT . '/' . $path);
    return BASE . $path . ($time ? '?v=' . $time : '');
}

/**
 * Opening hours, used by the home page and the footer.
 * "days" = ISO weekday numbers (1 = Monday), "time" = null when closed.
 *
 * @return array<int,array{day:string,time:?string,days:int[]}>
 */
function openingHours(): array
{
    return [
        ['day' => 'hours.weekdays', 'time' => '08:30 - 20:00', 'days' => [1, 2, 3, 4, 5]],
        ['day' => 'hours.saturday', 'time' => '09:00 - 14:00', 'days' => [6]],
        ['day' => 'hours.sunday',   'time' => null,            'days' => [7]],
    ];
}

/**
 * Is the library open at this moment? Uses openingHours() and the
 * server time (Europe/Athens, set in bootstrap.php).
 *
 * @return bool
 */
function isOpenNow(): bool
{
    $day = (int) date('N');
    $now = date('H:i');
    foreach (openingHours() as $row) {
        if ($row['time'] !== null && in_array($day, $row['days'], true)) {
            [$from, $to] = array_map('trim', explode('-', $row['time']));
            return $now >= $from && $now < $to;
        }
    }
    return false;
}

/**
 * Small "open now" / "closed now" label with a coloured dot.
 *
 * @return string HTML
 */
function openBadge(): string
{
    $open = isOpenNow();
    return '<span class="open-badge ' . ($open ? 'is-open' : 'is-closed') . '">'
        . e(__($open ? 'hours.open_now' : 'hours.closed_now')) . '</span>';
}

/**
 * Photos of the library placed in pictures/photos/ (jpg, jpeg, png, webp),
 * sorted by file name. The caption comes from the language file
 * ("1-reading-room.jpg" → key "photo.reading-room"); without a translation
 * the file name itself is shown, e.g. "reading room".
 *
 * @return array<int,array{src:string,caption:string}>
 */
function libraryPhotos(): array
{
    $files = glob(APP_ROOT . '/pictures/photos/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [];
    sort($files, SORT_NATURAL);

    $photos = [];
    foreach ($files as $file) {
        $name    = (string) preg_replace('/^\d+[-_ ]*/', '', pathinfo($file, PATHINFO_FILENAME));
        $caption = __('photo.' . $name);
        if ($caption === 'photo.' . $name) {
            $caption = trim(str_replace(['_', '-'], ' ', $name));
        }
        $photos[] = [
            'src'     => 'pictures/photos/' . rawurlencode(basename($file)),
            'caption' => $caption,
        ];
    }
    return $photos;
}

/**
 * Accessibility attributes for a required form field: CSS class,
 * aria-required and aria-invalid (true when the server found an error).
 *
 * @param array<string,string> $errors
 * @param string $field
 * @param string $class Extra CSS classes.
 * @return string HTML attributes
 */
function fieldAttrs(array $errors, string $field, string $class = ''): string
{
    $invalid = isset($errors[$field]);
    return sprintf(
        'class="%s" aria-required="true" aria-invalid="%s"',
        e(trim($class . ($invalid ? ' invalid' : ''))),
        $invalid ? 'true' : 'false'
    );
}

/**
 * Format a database date for display (dd/mm/yyyy).
 *
 * @param string $value DATE or DATETIME from the database.
 * @return string
 */
function fmtDate(string $value): string
{
    return date('d/m/Y', strtotime($value));
}

/**
 * For pages that change data: on POST check the CSRF token, and stop with a
 * redirect if it is wrong.
 *
 * @param string $back Page to return to.
 * @return bool True when this request is a valid POST.
 */
function isValidPost(string $back): bool
{
    if (!isPost()) {
        return false;
    }
    if (!Csrf::verify()) {
        flash('error', __('error.csrf'));
        redirect($back);
    }
    return true;
}

/**
 * Positive integer from the request, or 0.
 *
 * @param array<string,mixed> $source $_GET or $_POST.
 * @param string $key
 * @return int
 */
function intParam(array $source, string $key): int
{
    $value = $source[$key] ?? '';
    return is_string($value) && ctype_digit($value) ? (int) $value : 0;
}

/**
 * Loan due line: the date, with a warning when it has passed.
 *
 * @param string $due Y-m-d
 * @return string HTML
 */
function dueText(string $due): string
{
    $late = $due < date('Y-m-d');
    return badge(__($late ? 'loan.overdue' : 'loan.due', fmtDate($due)), $late ? 'late' : 'neutral');
}

/**
 * Small coloured label for a status, e.g. "Available" or "Overdue".
 *
 * @param string $text Already translated text.
 * @param string $tone ok (green), neutral (grey) or late (red).
 * @return string HTML
 */
function badge(string $text, string $tone = 'neutral'): string
{
    return '<span class="badge badge-' . e($tone) . '">' . e($text) . '</span>';
}

/**
 * Small book cover drawn with CSS: a spine and the first letter of the
 * title. Used in every list of books so all pages look alike.
 *
 * @param string $title
 * @return string HTML (decorative, hidden from screen readers)
 */
function bookCover(string $title): string
{
    $letter = mb_strtoupper(mb_substr(trim($title), 0, 1)) ?: '?';
    return '<span class="book-thumb" aria-hidden="true">' . e($letter) . '</span>';
}

/**
 * Heading block at the top of every dashboard page: the menu icon of the
 * page, its title, a short description and optional buttons on the right.
 *
 * @param string $title
 * @param string $description
 * @param string $href    Menu link of the page (to pick its icon).
 * @param string $actions Optional HTML (buttons) shown beside the title.
 * @return string HTML
 */
function pageHead(string $title, string $description, string $href, string $actions = ''): string
{
    $iconName = 'home';
    foreach (dashboardMenu((int) Auth::roleId()) as $item) {
        if ($item['href'] === $href) {
            $iconName = $item['icon'];
        }
    }
    return '<div class="page-head"><span class="page-icon">' . icon($iconName) . '</span>'
        . '<div class="page-title"><h1>' . e($title) . '</h1><p class="muted">' . e($description) . '</p></div>'
        . ($actions !== '' ? '<div class="page-actions">' . $actions . '</div>' : '') . '</div>';
}

/**
 * Friendly box shown when a list is empty.
 *
 * @param string $text     Already translated message.
 * @param string $href     Optional link target.
 * @param string $linkText Optional link text.
 * @return string HTML
 */
function emptyState(string $text, string $href = '', string $linkText = ''): string
{
    return '<div class="empty-state">' . icon('book') . '<p>' . e($text) . '</p>'
        . ($href !== '' ? '<a class="btn btn-secondary" href="' . e($href) . '">' . e($linkText) . '</a>' : '')
        . '</div>';
}
