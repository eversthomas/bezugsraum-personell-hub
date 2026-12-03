<?php
/** @var string $title */
/** @var string $content */
/** @var string|null $csrf */
/** @var string|null $bodyClass */
?>
<?php
$assets = \App\Core\Assets::shared();
$shortcutOn = !isset($captureShortcut) || $captureShortcut();
?>
<!doctype html>
<html lang="de" data-assets="<?= e($assets->version()) ?>"<?= !empty($showPages) ? ' data-pages="open"' : '' ?><?= $shortcutOn ? ' data-capture-key="on"' : '' ?>>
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
    <link rel="stylesheet" href="<?= e($assets->url('/assets/css/shell.css')) ?>">
    <script src="<?= e($assets->url('/assets/js/theme.js')) ?>"></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<?php if (!empty($shell)) : ?>
<?php
$areas = [
    ['key' => 'leitstand', 'label' => 'Leitstand', 'href' => '/', 'icon' => 'house'],
    ['key' => 'notizen', 'label' => 'Notizen', 'href' => '/notizen', 'icon' => 'book-open'],
    ['key' => 'aufgaben', 'label' => 'Aufgaben', 'href' => '/aufgaben', 'icon' => 'circle-check'],
    ['key' => 'inbox', 'label' => 'Inbox', 'href' => '/inbox', 'icon' => 'inbox'],
    ['key' => 'kalender', 'label' => 'Kalender', 'href' => '/kalender', 'icon' => 'calendar'],
];
$settings = [
    ['key' => 'quellen', 'label' => 'Kalenderquellen', 'href' => '/einstellungen/quellen', 'icon' => 'link'],
    ['key' => 'kontexte', 'label' => 'Kontexte', 'href' => '/einstellungen/kontexte', 'icon' => 'folder'],
    ['key' => 'planung', 'label' => 'Planung', 'href' => '/einstellungen/planung', 'icon' => 'sliders-horizontal'],
    ['key' => 'push', 'label' => 'Benachrichtigungen', 'href' => '/einstellungen/benachrichtigungen', 'icon' => 'bell'],
    ['key' => 'sicherheit', 'label' => 'Sicherheit', 'href' => '/einstellungen/sicherheit', 'icon' => 'key-round'],
    ['key' => 'links', 'label' => 'Schnellzugriff pflegen', 'href' => '/einstellungen/links', 'icon' => 'bookmark'],
];
$icon = static function (string $name): string {
    return '<svg class="icon" aria-hidden="true"><use href="#icon-' . e($name) . '"></use></svg>';
};
$active = $active ?? '';
$inboxTotal = isset($inboxCount) ? (int) $inboxCount() : 0;
$settingsActive = in_array($active, array_column($settings, 'key'), true);
$links = isset($quickLinks) ? $quickLinks() : [];
$colors = isset($contextColors) ? $contextColors() : [];
$crumbs = is_array($path ?? null) && $path !== [] ? $path : [$title];
?>
<div class="shell" data-shell>
    <?= \App\Core\IconSprite::markup() ?>
    <header class="mobilebar">
        <button type="button" class="mobilebar__button" data-nav-open aria-controls="nav" aria-expanded="false" aria-label="Menü öffnen">
            <?= $icon('menu') ?>
        </button>
        <strong><?= e($title) ?></strong>
    </header>
    <div class="scrim" data-nav-scrim hidden></div>
    <nav class="rail" aria-label="Arbeitsbereiche">
        <?php foreach ($areas as $item) : ?>
        <a class="rail__btn" href="<?= e($item['href']) ?>" data-tip="<?= e($item['label']) ?>"<?= $active === $item['key'] ? ' aria-current="page"' : '' ?> aria-label="<?= e($item['label']) ?><?= $item['key'] === 'inbox' && $inboxTotal > 0 ? ', ' . $inboxTotal : '' ?>">
            <?= $icon($item['icon']) ?>
            <?php if ($item['key'] === 'inbox' && $inboxTotal > 0) : ?>
            <span class="rail__count"><?= $inboxTotal > 99 ? '99+' : (string) $inboxTotal ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <a class="rail__btn rail__end" href="/einstellungen/quellen" data-tip="Einstellungen"<?= $settingsActive ? ' aria-current="page"' : '' ?> aria-label="Einstellungen"><?= $icon('settings') ?></a>
    </nav>
    <aside class="nav" id="nav" data-nav-panel>
        <button type="button" class="iconbtn" data-nav-close aria-label="Menü schließen"><?= $icon('x') ?></button>
        <ul class="tree" role="tree" aria-label="Navigation" data-tree>
            <?php
            $branches = [
                ['id' => 'bereiche', 'label' => 'Bereiche', 'items' => $areas],
                ['id' => 'einstellungen', 'label' => 'Einstellungen', 'items' => $settings],
            ];
            ?>
            <?php foreach ($branches as $branch) : ?>
            <li role="none">
                <div class="tree__row">
                    <button type="button" class="tree__toggle" role="treeitem" aria-level="1" aria-expanded="true" data-tree-item data-tree-toggle data-tree-branch="<?= e($branch['id']) ?>">
                        <svg class="icon tree__chevron" aria-hidden="true"><use href="#icon-chevron-down"></use></svg>
                        <?= e($branch['label']) ?>
                    </button>
                </div>
                <ul role="group">
                    <?php foreach ($branch['items'] as $item) : ?>
                    <li role="none">
                        <div class="tree__row">
                            <a role="treeitem" aria-level="2" data-tree-item href="<?= e($item['href']) ?>"<?= $active === $item['key'] ? ' aria-current="page"' : '' ?>><?= $icon($item['icon']) ?><?= e($item['label']) ?></a>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </li>
            <?php endforeach; ?>
            <?php if ($links !== []) : ?>
            <li role="none">
                <div class="tree__row">
                    <button type="button" class="tree__toggle" role="treeitem" aria-level="1" aria-expanded="true" data-tree-item data-tree-toggle data-tree-branch="schnellzugriff">
                        <svg class="icon tree__chevron" aria-hidden="true"><use href="#icon-chevron-down"></use></svg>
                        Schnellzugriff
                    </button>
                </div>
                <ul role="group">
                    <?php foreach ($links as $link) : ?>
                    <li role="none">
                        <div class="tree__row">
                            <a role="treeitem" aria-level="2" data-tree-item href="<?= e($link->url) ?>" target="_blank" rel="noopener noreferrer">
                                <span class="nav__icon nav__icon--source <?= e(\App\Calendar\Palette::classFor($colors[$link->context ?? ''] ?? '')) ?>" aria-hidden="true"><?= e($link->symbol) ?></span>
                                <?= e($link->label) ?>
                            </a>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </li>
            <?php endif; ?>
        </ul>
        <div class="nav__foot">
            <form method="post" action="/logout">
                <input type="hidden" name="_csrf" value="<?= e($csrf ?? '') ?>">
                <button class="btn btn--ghost btn--block" type="submit">Abmelden</button>
            </form>
        </div>
    </aside>
    <aside class="pages" data-pages-panel aria-label="Seiten"></aside>
    <div class="shell__main" data-shell-main>
        <header class="bar">
            <button type="button" class="iconbtn bar__toggle--rail" data-toggle="data-rail" aria-pressed="false" aria-label="Icon-Leiste ein- oder ausklappen"><?= $icon('menu') ?></button>
            <button type="button" class="iconbtn" data-toggle="data-nav" aria-pressed="false" aria-label="Navigation ein- oder ausklappen"><?= $icon('panel-left') ?></button>
            <p class="crumb"><?php foreach ($crumbs as $i => $crumb) : ?><?php if ($i > 0) : ?> · <?php endif; ?><?php if ($i === count($crumbs) - 1) : ?><strong><?= e($crumb) ?></strong><?php else : ?><?= e($crumb) ?><?php endif; ?><?php endforeach; ?></p>
            <time class="bar__now tnum" data-clockbar data-now-line datetime="">–</time>
            <form class="search" role="search" data-search>
                <label class="visually-hidden" for="q">Suche</label>
                <svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
                <input id="q" data-search-input type="search" placeholder="Suchen" autocomplete="off">
                <div class="searchpop" data-search-pop hidden></div>
            </form>
            <button type="button" class="btn" data-capture-open<?= $shortcutOn ? ' aria-keyshortcuts="f" title="Festhalten (f)"' : '' ?>>Festhalten</button>
            <button type="button" class="iconbtn" data-toggle="data-context" aria-pressed="false" aria-label="Kontextspalte ein- oder ausklappen"><?= $icon('panel-right') ?></button>
            <div class="segment" role="group" aria-label="Darstellung">
                <button type="button" data-theme-set="auto" aria-pressed="false">Auto</button>
                <button type="button" data-theme-set="light" aria-pressed="false" aria-label="Hell"><?= $icon('sun') ?></button>
                <button type="button" data-theme-set="dark" aria-pressed="false" aria-label="Dunkel"><?= $icon('moon') ?></button>
            </div>
        </header>
<?= $content ?>
    </div>
    <aside class="context" data-context-panel aria-label="Heute">
        <button type="button" class="iconbtn" data-toggle="data-context" aria-pressed="false" aria-label="Kontextspalte zuklappen"><?= $icon('panel-right') ?></button>
        <div class="context__clock" data-clockbar>
            <time class="context__time tnum" data-now datetime="">–:–</time>
            <span data-now-date></span>
            <span class="tnum" data-now-week>KW –</span>
        </div>
        <div data-context-month></div>
        <ul class="context__day" data-context-today></ul>
    </aside>
    <div class="scrim composer-scrim" data-composer-scrim hidden></div>
    <form class="card composer" method="post" action="/erfassen" data-capture data-capture-stay hidden role="dialog" aria-modal="true" aria-labelledby="composer-label">
        <p class="visually-hidden" id="composer-label">Festhalten</p>
        <input type="hidden" name="_csrf" value="<?= e($csrf ?? '') ?>">
        <input type="hidden" name="origin" value="text" data-capture-origin>
        <div class="capturefield">
            <label class="visually-hidden" for="composer-text">Text</label>
            <textarea class="capturefield__text" id="composer-text" name="text" rows="4" maxlength="10000" placeholder="Was geht dir durch den Kopf?" required data-capture-text></textarea>
            <div class="capturefield__tools">
                <button type="button" class="iconbtn" data-capture-voice aria-label="Sprechen"><?= $icon('mic') ?></button>
                <button type="button" class="iconbtn" data-capture-photo aria-label="Foto"><?= $icon('camera') ?></button>
            </div>
        </div>
        <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-capture-file>
        <p class="small muted" data-capture-status role="status"></p>
    </form>
</div>
<?php else : ?>
<?= $content ?>
<?php endif; ?>
<div class="toast" data-toast hidden role="status"></div>
<script type="module" src="<?= e($assets->url('/assets/js/app.js')) ?>"></script>
</body>
</html>
