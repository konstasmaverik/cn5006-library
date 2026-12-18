<?php
/**
 * Library photo shown beside the login and register forms on wide screens
 * (hidden on phones and tablets, and not downloaded there: loading="lazy").
 *
 * Optional variable: int $photoIndex  Which photo from pictures/photos/ (0 = first).
 */
defined('APP_ROOT') || exit;

$authPhotos = libraryPhotos();
$authPhoto  = $authPhotos[$photoIndex ?? 0] ?? $authPhotos[0] ?? null;
?>
<?php if ($authPhoto): ?>
    <img class="auth-photo" src="<?= BASE . e($authPhoto['src']) ?>" alt="" loading="lazy" width="1600" height="1194">
<?php endif; ?>
