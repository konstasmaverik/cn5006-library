<?php
/**
 * Public home page: what the library offers, which books are free right now,
 * services, announcements and everything needed for a visit (with a map).
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$pageTitle = __('app.org');
$bodyClass = 'home';
$extraHead = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" '
    . 'integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">';
$extraScripts = '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" '
    . 'integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>' . "\n"
    . '<script src="' . asset('assets/js/map.js') . '" defer></script>';

// The one main action depends on who is looking.
if (!Auth::check()) {
    $action = ['register.php', 'home.cta_guest'];
} elseif (Auth::hasRole(ROLE_MEMBER)) {
    $action = ['member/catalog.php', 'home.cta_member'];
} else {
    $action = ['dashboard.php', 'home.cta_staff'];
}

// Live data from the catalogue; the page still works if the database is down.
$shelf  = [];
$copies = null;
try {
    $shelf  = array_slice(Book::search('', true), 0, 5);
    $copies = Book::counts();
} catch (PDOException $e) {
    logError($e);
}

// Services and announcements (texts are in lang/el.php and lang/en.php)
$services = ['svc.lending' => 'book', 'svc.reading' => 'lamp', 'svc.kids' => 'balloon', 'svc.internet' => 'wifi', 'svc.events' => 'calendar'];
$news = [
    ['date' => '2026-11-18', 'key' => 'news.1'],
    ['date' => '2026-11-04', 'key' => 'news.2'],
    ['date' => '2026-10-21', 'key' => 'news.3'],
];
// Real photos from pictures/photos/ if any, otherwise the drawing.
$photos    = libraryPhotos();
$mainPhoto = array_shift($photos) ?? ['src' => 'pictures/reading-room.svg', 'caption' => __('img.reading')];
$gallery   = array_slice($photos, 0, 6);

// Opening hours (see openingHours() in helpers.php) and today's line.
$hours = openingHours();
$today     = (int) date('N');
$todayTime = null;
foreach ($hours as $row) {
    if (in_array($today, $row['days'], true)) {
        $todayTime = $row['time'];
    }
}

/** Print one announcement. */
$printNews = static function (array $item): void { ?>
    <li>
        <h3><?= e(__($item['key'] . '.t')) ?></h3>
        <p><time datetime="<?= $item['date'] ?>"><?= fmtDate($item['date']) ?></time>. <?= e(__($item['key'] . '.d')) ?></p>
    </li>
<?php };

require __DIR__ . '/includes/views/header.php';
require __DIR__ . '/includes/views/backdrop.php';
?>
<main id="main">
    <div class="container intro">
        <div>
            <h1><?= e(__('home.offer')) ?></h1>
            <p class="lead"><?= e(__('home.terms')) ?></p>
            <p><a class="btn" href="<?= $action[0] ?>"><?= e(__($action[1])) ?></a></p>
            <p class="today-line"><?= openBadge() ?> <a href="#visit"><?= e($todayTime ? __('home.open_today', $todayTime) : __('home.closed_today')) ?></a></p>
        </div>
        <img class="hero-photo" src="<?= e($mainPhoto['src']) ?>" alt="<?= e($mainPhoto['caption']) ?>" width="1600" height="1194">
    </div>

    <?php if ($copies): ?>
        <section class="container section" aria-labelledby="shelf-title">
            <h2 id="shelf-title"><?= e(__('home.shelf')) ?></h2>
            <div>
                <p><?= e(__('home.shelf_count', $copies['available'], $copies['total'])) ?></p>
                <ul class="shelf">
                    <?php foreach ($shelf as $book): ?>
                        <li class="mini-book">
                            <strong class="mini-title"><?= e($book['title']) ?></strong>
                            <span class="mini-author"><?= e($book['author']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (!Auth::check()): ?>
                    <p><a href="login.php"><?= e(__('home.shelf_more')) ?></a></p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php require __DIR__ . '/includes/views/how_book.php'; ?>

    <section class="container section" id="services" aria-labelledby="services-title">
        <h2 id="services-title"><?= e(__('services.title')) ?></h2>
        <dl class="pairs services">
            <?php foreach ($services as $key => $iconName): ?>
                <div><dt><span class="service-icon"><?= icon($iconName) ?></span><?= e(__($key . '.t')) ?></dt><dd><?= e(__($key . '.d')) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>

    <section class="container section" id="news" aria-labelledby="news-title">
        <h2 id="news-title"><?= e(__('news.title')) ?></h2>
        <div>
            <ul class="plain"><?php $printNews($news[0]); ?></ul>
            <details>
                <summary><?= e(__('news.older')) ?></summary>
                <ul class="plain"><?php array_map($printNews, array_slice($news, 1)); ?></ul>
            </details>
        </div>
    </section>

    <section class="container section" id="about" aria-labelledby="about-title">
        <h2 id="about-title"><?= e(__('about.title')) ?></h2>
        <div>
            <p><?= e(__('about.p1')) ?></p>
            <p><?= e(__('about.p2')) ?></p>
            <p><?= e(__('about.p3')) ?></p>
            <?php if ($gallery): ?>
                <ul class="gallery">
                    <?php foreach ($gallery as $photo): ?>
                        <li><img src="<?= e($photo['src']) ?>" alt="<?= e($photo['caption']) ?>" loading="lazy"></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <section class="container section" id="visit" aria-labelledby="visit-title">
        <h2 id="visit-title"><?= e(__('visit.title')) ?></h2>
        <div>
            <p><?= openBadge() ?></p>
            <table class="hours">
                <caption><?= e(__('hours.title')) ?></caption>
                <?php foreach ($hours as $row): ?>
                    <?php $isToday = in_array($today, $row['days'], true); ?>
                    <tr <?= $isToday ? 'class="today"' : '' ?>>
                        <th scope="row"><?= e(__($row['day'])) ?><?= $isToday ? ' (' . e(__('hours.today')) . ')' : '' ?></th>
                        <td><?= e($row['time'] ?? __('hours.closed')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <p class="muted"><?= e(__('hours.note')) ?></p>
            <p><?= e(__('contact.address')) ?><br>
                <a href="tel:+302100000000"><?= e(__('contact.phone')) ?></a><br>
                <a href="mailto:<?= e(__('contact.email')) ?>"><?= e(__('contact.email')) ?></a></p>
            <p><?= e(__('location.directions')) ?></p>
            <div id="map" class="map" role="region" aria-label="<?= e(__('location.map_label')) ?>"
                 data-lat="<?= LIBRARY_LAT ?>" data-lng="<?= LIBRARY_LNG ?>"
                 data-title="<?= e(__('app.name')) ?>"
                 data-popup="<?= e(__('contact.address')) ?>"></div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/views/footer.php'; ?>
