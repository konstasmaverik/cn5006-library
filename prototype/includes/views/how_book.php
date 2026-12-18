<?php
/**
 * Home page section "How borrowing works", laid out as an open hardback.
 * The page turning is pure CSS (see "book" in assets/css/style.css).
 */
defined('APP_ROOT') || exit;

// Simple line drawings, one per block of text.
$drawings = [
    // searching the catalogue
    'search' => '<rect x="16" y="10" width="66" height="44" rx="3"/><path d="M8 62h82l-6-8H14z M27 23h26 M27 32h18 M27 41h22"/>'
        . '<circle cx="82" cy="30" r="15" fill="#fbf6ea"/><path d="M93 41l17 18"/>',
    // collecting at the desk
    'desk'   => '<path d="M6 46h108 M14 46v22 M106 46v22 M24 46a12 12 0 0 1 24 0 M36 34v-5 M32 29h8"/>'
        . '<path d="M60 46v-8h40v8 M64 38v-9h32v9 M70 29v9 M72 20l12-8 12 8"/>',
    // returning in time
    'return' => '<rect x="12" y="14" width="46" height="50" rx="3"/><path d="M12 28h46 M23 9v10 M47 9v10 M24 46l8 8 15-16"/>'
        . '<path d="M106 30c-4-16-28-18-36-3 M68 15l2 13 13-3"/><path d="M70 46h38v16H70z M77 46v16"/>',
    // library card
    'card'   => '<rect x="18" y="12" width="84" height="50" rx="5"/><path d="M31 12v27l8-7 8 7V12 M58 32h31 M58 42h22 M31 51h58"/>',
];

// pathLength="1" lets the CSS "draw" every line with the same timing.
$drawings = array_map(
    static fn (string $svg): string => preg_replace('/<(rect|path|circle) /', '<$1 pathLength="1" ', $svg),
    $drawings
);

/** One block on a page: drawing, heading, text. */
$block = static function (string $drawing, string $key, mixed ...$args) use ($drawings): void { ?>
    <div class="step">
        <svg class="ink" viewBox="0 0 120 72" aria-hidden="true" focusable="false"><?= $drawings[$drawing] ?></svg>
        <h3><?= e(__($key . '.t')) ?></h3>
        <p><?= e(__($key . '.d', ...$args)) ?></p>
    </div>
<?php };
?>
<section class="container how" aria-labelledby="how-title">
    <div class="how-pin">
        <h2 id="how-title"><?= e(__('how.title')) ?></h2>
        <div class="book-stage">
            <div class="book">
                <div class="board" aria-hidden="true"></div>
                <div class="leaf leaf-cover" aria-hidden="true">
                    <div class="face endpaper"></div>
                    <div class="face verso cover">
                        <span class="cover-title"><?= e(__('app.short')) ?></span>
                        <span class="cover-sub"><?= e(__('app.org')) ?></span>
                    </div>
                </div>
                <div class="leaf leaf-blank" aria-hidden="true">
                    <div class="face paper left"></div>
                    <div class="face verso paper right"></div>
                </div>
                <div class="leaf leaf-text">
                    <div class="face paper left">
                        <?php $block('search', 'how.1'); ?>
                        <?php $block('desk', 'how.2'); ?>
                        <span class="page-no" aria-hidden="true">1</span>
                    </div>
                    <div class="face verso paper right" aria-hidden="true"></div>
                </div>
                <div class="paper right page-last">
                    <?php $block('return', 'how.3', LOAN_DAYS); ?>
                    <?php $block('card', 'how.tip', MAX_BOOKS_PER_MEMBER); ?>
                    <span class="page-no" aria-hidden="true">2</span>
                    <span class="ribbon" aria-hidden="true"></span>
                </div>
            </div>
        </div>
    </div>
</section>
