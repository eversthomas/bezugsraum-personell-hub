<?php
/** @var string $csrf */
/** @var array{today: list<array{title: string, location: string, allDay: bool, when: string, source: string, class: string}>, upcoming: list<array{title: string, location: string, allDay: bool, when: string, source: string, class: string}>, inbox: list<array{id: int, title: string, when: string}>, inboxCount: int, tasks: array{overdue: int, today: int, items: list<array{id: int, title: string, due: ?string, context: ?string, recurring: bool}>}} $home */
/** @var list<\App\Links\QuickLink> $linkRows */
/** @var array<string, string> $linkColors */
/** @var bool $recoveryHint */

$eventRow = static function (array $event): void {
    $place = $event['location'] !== '' ? ' · ' . $event['location'] : '';
    echo '<li class="home-row ' . e($event['class']) . '">';
    echo '<span class="home-row__text">';
    echo '<span class="home-row__title clamp-2">' . e($event['time'] . ' · ' . $event['title']) . '</span>';
    echo '<span class="home-row__meta muted">' . e($event['source'] . $place) . '</span>';
    echo '</span></li>';
};
$eventList = static function (array $events, string $empty, bool $grouped) use ($eventRow): void {
    if ($events === []) {
        echo '<p class="muted">' . e($empty) . '</p>';

        return;
    }
    echo '<div class="home-days">';
    $lastDay = null;
    $open = false;
    foreach ($events as $event) {
        $day = $grouped ? (string) ($event['day'] ?? '') : '';
        if ($day !== '' && $day !== $lastDay) {
            if ($open) {
                echo '</ul>';
            }
            echo '<p class="home-day">' . e($day) . '</p><ul class="home-list">';
            $lastDay = $day;
            $open = true;
        } elseif (!$open) {
            echo '<ul class="home-list">';
            $open = true;
        }
        $eventRow($event);
    }
    if ($open) {
        echo '</ul>';
    }
    echo '</div>';
};
?>
<main class="leitstand" data-home>
    <?php if (!empty($recoveryHint)) : ?>
    <p class="notice notice--warn">Weniger als drei Wiederherstellungscodes übrig. <a href="/einstellungen/sicherheit">Neue Codes erzeugen</a></p>
    <?php endif; ?>
    <section class="quick" aria-label="Schnell erfassen">
        <?php
        $prefill = '';
        $origin = 'text';
        require __DIR__ . '/items/capture_form.php';
        ?>
        <p class="small muted" data-capture-status role="status"></p>
    </section>

    <div class="board">
        <section class="card board__wide" aria-labelledby="home-today">
            <h2 id="home-today">Heute</h2>
            <div data-home-today><?php $eventList($home['today'], 'Heute keine Termine.', false); ?></div>
        </section>

        <section class="card" aria-labelledby="home-next">
            <h2 id="home-next">Nächste Termine</h2>
            <div data-home-next><?php $eventList($home['upcoming'], 'Keine weiteren Termine in den nächsten 7 Tagen.', true); ?></div>
        </section>

        <section class="card" aria-labelledby="home-inbox">
            <h2 id="home-inbox">Inbox<?= $home['inboxCount'] > 0 ? ' · ' . (int) $home['inboxCount'] : '' ?></h2>
            <div data-home-inbox>
                <?php if ($home['inbox'] === []) : ?>
                    <p class="muted">Die Inbox ist leer.</p>
                <?php else : ?>
                    <ul class="home-list">
                        <?php foreach ($home['inbox'] as $item) : ?>
                            <li class="home-row">
                                <span class="home-row__text"><span class="home-row__title clamp-2"><?= e($item['title']) ?></span>
                                <span class="home-row__meta muted tnum"><?= e($item['when']) ?></span></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <p class="small"><a href="/inbox">Inbox öffnen</a></p>
        </section>

        <section class="card" aria-labelledby="home-tasks">
            <h2 id="home-tasks">Aufgaben</h2>
            <div data-home-tasks>
                <?php if ($home['tasks']['items'] === []) : ?>
                    <p class="muted">Keine fälligen Aufgaben.</p>
                <?php else : ?>
                    <ul class="tasks">
                        <?php foreach ($home['tasks']['items'] as $task) : ?>
                            <li class="task">
                                <button type="button" class="task__check" data-task-id="<?= (int) $task['id'] ?>" aria-label="<?= e('Erledigt: ' . $task['title']) ?>"></button>
                                <a class="task__title clamp-2" href="/aufgaben/<?= (int) $task['id'] ?>"><?= e($task['title']) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <p class="small"><a href="/aufgaben">Alle Aufgaben</a></p>
        </section>

        <section class="card" aria-labelledby="home-links">
            <h2 id="home-links">Schnellzugriff</h2>
            <?php if ($linkRows === []) : ?>
                <p class="muted">Keine Schnellzugriffe.</p>
            <?php else : ?>
                <ul class="home-list">
                    <?php foreach ($linkRows as $link) : ?>
                        <li class="home-row">
                            <a class="home-row__link" href="<?= e($link->url) ?>" target="_blank" rel="noopener noreferrer">
                                <span class="nav__icon <?= e(\App\Calendar\Palette::classFor($linkColors[$link->context ?? ''] ?? '')) ?>" aria-hidden="true"><?= e($link->symbol) ?></span>
                                <span><?= e($link->label) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <p class="small"><a href="/einstellungen/links">Schnellzugriff pflegen</a></p>
        </section>
    </div>
</main>
<script type="application/json" id="home-data"><?= json_encode($home, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="<?= e(\App\Core\Assets::shared()->url('/assets/js/capture.js')) ?>"></script>
<script type="module" src="<?= e(\App\Core\Assets::shared()->url('/assets/js/home.js')) ?>"></script>
