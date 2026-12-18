<?php
/**
 * Home page background: a few faint line drawings of library things
 * (open book, bookmark, stack of books, loose pages, reading glasses).
 * They drift at different speeds while the page scrolls (see "backdrop"
 * in assets/css/style.css). Decorative only, hidden from screen readers.
 */
defined('APP_ROOT') || exit;

$shapes = [
    'open-book' => ['0 0 200 120', '<path d="M100 20C80 8 40 6 10 14v92c30-8 70-6 90 6 20-12 60-14 90-6V14c-30-8-70-6-90 6z M100 20v92 M22 32c22-4 46-3 66 4 M22 48c22-4 46-3 66 4 M22 64c22-4 46-3 66 4 M112 36c20-7 44-8 66-4 M112 52c20-7 44-8 66-4 M112 68c20-7 44-8 66-4"/>'],
    'ribbon'    => ['0 0 40 160', '<path d="M6 4h28v150l-14-14-14 14z M14 4v120"/>'],
    'stack'     => ['0 0 200 140', '<rect x="20" y="96" width="160" height="30" rx="3"/><rect x="34" y="62" width="140" height="30" rx="3" transform="rotate(-3 104 77)"/><rect x="28" y="28" width="150" height="30" rx="3" transform="rotate(2 103 43)"/><path d="M40 96v30 M52 63v30 M44 28v30"/>'],
    'page-a'    => ['0 0 80 100', '<rect x="4" y="4" width="72" height="92" rx="2"/><path d="M16 24h48 M16 36h48 M16 48h40 M16 60h48 M16 72h30"/>'],
    'page-b'    => ['0 0 80 100', '<rect x="4" y="4" width="72" height="92" rx="2"/><path d="M16 24h40 M16 36h48 M16 48h48 M16 60h26"/>'],
    'glasses'   => ['0 0 120 50', '<circle cx="30" cy="28" r="18"/><circle cx="90" cy="28" r="18"/><path d="M48 26c6-6 18-6 24 0 M12 24L2 14 M108 24l10-10"/>'],
];
?>
<div class="backdrop" aria-hidden="true">
    <?php foreach ($shapes as $name => [$viewBox, $svg]): ?>
        <svg class="bd bd-<?= $name ?>" viewBox="<?= $viewBox ?>" focusable="false"><?= $svg ?></svg>
    <?php endforeach; ?>
</div>
