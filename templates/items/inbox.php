<?php
/** @var string $csrf */
/** @var string $prefill */
/** @var string $origin */
/** @var list<array<string, mixed>> $rows */
/** @var list<array{key: string, label: string, color: string}> $contexts */
/** @var array{type: string, message: string}|null $flash */
$origins = ['text' => 'Text', 'voice' => 'Sprache', 'photo' => 'Foto', 'link' => 'Link', 'share' => 'Geteilt'];
$icon = static function (string $name): string {
    return '<svg class="icon" aria-hidden="true"><use href="#icon-' . e($name) . '"></use></svg>';
};
?>
<main class="page" data-inbox-page>
    <h1>Inbox</h1>
    <p class="muted">Zuerst festhalten, danach als Aufgabe oder Notiz einsortieren.</p>

    <?php if ($flash !== null) : ?>
    <div class="notice notice--<?= e($flash['type'] === 'ok' ? 'ok' : 'error') ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <section class="inbox-capture" aria-label="Erfassen">
        <?php require __DIR__ . '/capture_form.php'; ?>
        <p class="small muted" data-capture-status role="status"></p>
    </section>

    <?php if ($rows === []) : ?>
    <p class="card muted">Die Inbox ist leer.</p>
    <?php endif; ?>

    <?php foreach ($rows as $row) : ?>
    <article class="card inbox-item" id="eintrag-<?= e($row['id']) ?>">
        <header>
            <h2><?= e($row['title']) ?></h2>
            <p class="small muted"><?= e($row['created']) ?> · <?= e($origins[$row['origin']] ?? 'Text') ?></p>
        </header>
        <?php foreach ($row['photos'] as $photoId) : ?>
        <a href="/media/<?= e($photoId) ?>" target="_blank" rel="noopener"><img class="photo" src="/media/<?= e($photoId) ?>" alt="Foto zum Eintrag" loading="lazy"></a>
        <?php endforeach; ?>
        <?php if ($row['body'] !== '') : ?>
        <p class="inbox-item__body"><?= nl2br(e($row['body'])) ?></p>
        <?php endif; ?>
        <div class="choice">
        <form class="choice__form" method="post" action="/inbox/<?= e($row['id']) ?>/einsortieren">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <button class="btn" type="submit" name="type" value="task"><?= $icon('circle-check') ?> Aufgabe</button>
            <button class="btn btn--quiet" type="submit" name="type" value="note"><?= $icon('book-open') ?> Notiz</button>
            <button class="btn btn--quiet" type="button" data-more aria-expanded="false" aria-controls="mehr-<?= e($row['id']) ?>">Mehr</button>
            <div class="morebox" id="mehr-<?= e($row['id']) ?>" hidden>
                <label class="visually-hidden" for="ctx-<?= e($row['id']) ?>">Kontext</label>
                <select class="input" id="ctx-<?= e($row['id']) ?>" name="context">
                    <option value="">Kontext wählen</option>
                    <?php foreach ($contexts as $context) : ?>
                    <option value="<?= e($context['key']) ?>"><?= e($context['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="visually-hidden" for="due-<?= e($row['id']) ?>">Fällig am</label>
                <input class="input" id="due-<?= e($row['id']) ?>" name="due" type="date" aria-label="Fällig am">
            </div>
        </form>
        <form class="choice__form" method="post" action="/inbox/<?= e($row['id']) ?>/loeschen" data-undo>
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <button class="btn btn--quiet" type="submit">Löschen</button>
        </form>
        </div>
    </article>
    <?php endforeach; ?>
</main>
<script type="module" src="<?= e(\App\Core\Assets::shared()->url('/assets/js/capture.js')) ?>"></script>
<script type="module" src="<?= e(\App\Core\Assets::shared()->url('/assets/js/inbox.js')) ?>"></script>
