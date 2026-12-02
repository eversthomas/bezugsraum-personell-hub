<?php
/** @var string $title */
/** @var string $content */
/** @var string|null $csrf */
/** @var string|null $bodyClass */
?>
<?php $assets = \App\Core\Assets::shared(); ?>
<!doctype html>
<html lang="de" data-assets="<?= e($assets->version()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="color-scheme" content="light dark">
    <?php if (!empty($csrf)) : ?>
    <meta name="csrf" content="<?= e($csrf) ?>">
    <?php endif; ?>
    <title><?= e($title) ?></title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#1c1917">
    <link rel="icon" href="/assets/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
    <link rel="preload" href="<?= e($assets->url('/assets/fonts/atkinson-hyperlegible-next-latin-wght-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e($assets->url('/assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e($assets->url('/assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e($assets->url('/assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e($assets->url('/assets/css/views.css')) ?>">
    <script src="<?= e($assets->url('/assets/js/theme.js')) ?>"></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<?php if (!empty($shell)) : ?>
<?php
$areas = [
    ['key' => 'leitstand', 'label' => 'Leitstand', 'href' => '/', 'icon' => 'house'],
    ['key' => 'kalender', 'label' => 'Kalender', 'href' => '/kalender', 'icon' => 'calendar'],
    ['key' => 'aufgaben', 'label' => 'Aufgaben', 'href' => '/aufgaben', 'icon' => 'circle-check'],
    ['key' => 'notizen', 'label' => 'Notizen', 'href' => '/notizen', 'icon' => 'book-open'],
    ['key' => 'inbox', 'label' => 'Inbox', 'href' => '/inbox', 'icon' => 'inbox'],
];
$settings = [
    ['key' => 'quellen', 'label' => 'Kalenderquellen', 'href' => '/einstellungen/quellen', 'icon' => 'link'],
    ['key' => 'planung', 'label' => 'Planung', 'href' => '/einstellungen/planung', 'icon' => 'sliders-horizontal'],
    ['key' => 'push', 'label' => 'Benachrichtigungen', 'href' => '/einstellungen/benachrichtigungen', 'icon' => 'bell'],
    ['key' => 'sicherheit', 'label' => 'Sicherheit', 'href' => '/einstellungen/sicherheit', 'icon' => 'key-round'],
    ['key' => 'links', 'label' => 'Schnellzugriff pflegen', 'href' => '/einstellungen/links', 'icon' => 'bookmark'],
];
$icon = static function (string $name): string {
    return '<svg class="icon" aria-hidden="true"><use href="#icon-' . e($name) . '"></use></svg>';
};
$active = $active ?? '';
?>
<div class="shell" data-shell>
    <?= \App\Core\IconSprite::markup() ?>
    <header class="mobilebar">
        <button type="button" class="mobilebar__button" data-nav-open aria-controls="sidebar" aria-expanded="false" aria-label="Menü öffnen">
            <?= $icon('menu') ?>
        </button>
        <strong><?= e($title) ?></strong>
    </header>
    <div class="scrim" data-nav-scrim hidden></div>
    <aside class="sidebar" id="sidebar" data-sidebar aria-label="Hauptnavigation">
        <div class="sidebar__head">
            <span class="sidebar__brand">Personal Hub</span>
            <button type="button" class="sidebar__close" data-nav-close aria-label="Menü schließen"><?= $icon('x') ?></button>
        </div>
        <div class="sidebar__nav">
            <nav aria-label="Arbeitsbereiche">
                <?php foreach ($areas as $item) : ?>
                <a class="nav__item<?= $active === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $active === $item['key'] ? ' aria-current="page"' : '' ?> title="<?= e($item['label']) ?>">
                    <span class="nav__icon" aria-hidden="true"><?= $icon($item['icon']) ?></span>
                    <span class="nav__label"><?= e($item['label']) ?></span>
                </a>
                <?php endforeach; ?>
            </nav>
            <nav aria-label="Einstellungen">
                <p class="sidebar__group">Einstellungen</p>
                <?php foreach ($settings as $item) : ?>
                <a class="nav__item<?= $active === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $active === $item['key'] ? ' aria-current="page"' : '' ?> title="<?= e($item['label']) ?>">
                    <span class="nav__icon" aria-hidden="true"><?= $icon($item['icon']) ?></span>
                    <span class="nav__label"><?= e($item['label']) ?></span>
                </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php
        $links = isset($quickLinks) ? $quickLinks() : [];
        $colors = isset($contextColors) ? $contextColors() : [];
        ?>
        <?php if ($links !== []) : ?>
        <nav class="sidebar__links" aria-label="Schnellzugriff">
            <p class="sidebar__heading">Schnellzugriff</p>
            <?php foreach ($links as $link) : ?>
            <a class="nav__item" href="<?= e($link->url) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($link->label) ?> (neuer Tab)">
                <span class="nav__icon <?= e(\App\Calendar\Palette::classFor($colors[$link->context ?? ''] ?? '')) ?> nav__icon--source" aria-hidden="true"><?= e($link->symbol) ?></span>
                <span class="nav__label"><?= e($link->label) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <div class="sidebar__foot">
            <div class="segment" role="group" aria-label="Darstellung">
                <button type="button" data-theme-set="auto" aria-pressed="false">Auto</button>
                <button type="button" data-theme-set="light" aria-pressed="false">Hell</button>
                <button type="button" data-theme-set="dark" aria-pressed="false">Dunkel</button>
            </div>
            <form method="post" action="/logout">
                <input type="hidden" name="_csrf" value="<?= e($csrf ?? '') ?>">
                <button class="btn btn--ghost btn--block" type="submit">Abmelden</button>
            </form>
            <button type="button" class="sidebar__collapse" data-nav-collapse aria-pressed="false">Menü einklappen</button>
        </div>
    </aside>
    <div class="shell__main" data-shell-main>
        <header class="clockbar" data-clockbar aria-label="Datum und Uhrzeit">
            <time class="clockbar__time tnum" data-now datetime="">--:--</time>
            <span class="clockbar__date" data-now-date></span>
            <span class="clockbar__week tnum" data-now-week>KW --</span>
        </header>
<?= $content ?>
    </div>
</div>
<?php else : ?>
<?= $content ?>
<?php endif; ?>
<script type="module" src="<?= e($assets->url('/assets/js/app.js')) ?>"></script>
</body>
</html>
