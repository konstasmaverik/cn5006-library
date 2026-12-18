<?php
/**
 * Shared footer and scripts for public pages: who we are, contact details,
 * opening hours and quick links.
 *
 * Optional variable:
 *   string $extraScripts  Extra <script> tags (e.g. Leaflet + map.js).
 */
defined('APP_ROOT') || exit;

$extraScripts ??= '';
// Section links: only "#..." on the home page, "index.php#..." elsewhere (set in header.php).
$anchor ??= BASE . 'index.php';
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-about">
            <a class="brand" href="<?= BASE ?>index.php">
                <img src="<?= BASE ?>pictures/logo.svg" alt="" width="32" height="32">
                <span><?= e(__('app.short')) ?></span>
            </a>
            <p><?= e(__('footer.about')) ?></p>
        </div>

        <div>
            <h2><?= e(__('footer.contact')) ?></h2>
            <p><?= e(__('contact.address')) ?><br>
                <a href="tel:+302100000000"><?= e(__('contact.phone')) ?></a><br>
                <a href="mailto:<?= e(__('contact.email')) ?>"><?= e(__('contact.email')) ?></a></p>
        </div>

        <div>
            <h2><?= e(__('hours.title')) ?></h2>
            <ul class="footer-list">
                <?php foreach (openingHours() as $row): ?>
                    <li><?= e(__($row['day'])) ?>: <span class="nowrap"><?= e($row['time'] ?? __('hours.closed')) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <nav aria-labelledby="footer-links">
            <h2 id="footer-links"><?= e(__('footer.links')) ?></h2>
            <ul class="footer-list">
                <li><a href="<?= $anchor ?>#services"><?= e(__('nav.services')) ?></a></li>
                <li><a href="<?= $anchor ?>#news"><?= e(__('nav.news')) ?></a></li>
                <li><a href="<?= $anchor ?>#visit"><?= e(__('nav.visit')) ?></a></li>
                <?php if (Auth::check()): ?>
                    <li><a href="<?= BASE ?>dashboard.php"><?= e(__('nav.dashboard')) ?></a></li>
                <?php else: ?>
                    <li><a href="<?= BASE ?>login.php"><?= e(__('nav.login')) ?></a></li>
                    <li><a href="<?= BASE ?>register.php"><?= e(__('nav.register')) ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <div class="container footer-base">
        <p>&copy; <?= date('Y') ?> <?= e(__('app.name')) ?>. <?= e(__('footer.rights')) ?></p>
    </div>
</footer>

<?php require APP_ROOT . '/includes/views/scripts.php'; ?>
<?= $extraScripts ?>
</body>
</html>
