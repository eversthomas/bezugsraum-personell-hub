<?php
/** @var string $csrf */
/** @var list<array{key: string, label: string, color: string, sort: int}> $rows */
/** @var array<string, array{hex: string, label: string}> $palette */
/** @var array{type: string, message: string}|null $flash */
?>
<main class="page page--narrow">
    <h1>Kontexte</h1>
    <p class="muted">Der interne Name bleibt. Geändert werden Bezeichnung, Farbe und Reihenfolge.</p>
    <?php if ($flash !== null) : ?>
    <div class="notice notice--<?= e($flash['type'] === 'ok' ? 'ok' : 'error') ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <?php foreach ($rows as $index => $row) : ?>
    <?php
        $colorKey = 'blue';
        foreach ($palette as $key => $color) {
            if (strcasecmp($color['hex'], $row['color']) === 0) {
                $colorKey = $key;
            }
        }
    ?>
    <section class="card">
        <form method="post" action="/einstellungen/kontexte/<?= e($row['key']) ?>">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <div class="field">
                <label for="label-<?= e($row['key']) ?>">Bezeichnung</label>
                <input class="input" id="label-<?= e($row['key']) ?>" name="label" type="text" maxlength="80" value="<?= e($row['label']) ?>" required>
            </div>
            <fieldset class="field swatches">
                <legend>Farbe</legend>
                <div class="swatches__row">
                    <?php foreach ($palette as $key => $color) : ?>
                    <label class="swatch src-<?= e($key) ?>">
                        <input type="radio" name="color" value="<?= e($key) ?>"<?= $key === $colorKey ? ' checked' : '' ?>>
                        <span class="swatch__chip"></span>
                        <span class="visually-hidden"><?= e($color['label']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="actions">
                <button class="btn btn--small" type="submit">Speichern</button>
            </div>
        </form>
        <div class="actions">
            <?php if ($index > 0) : ?>
            <form method="post" action="/einstellungen/kontexte/<?= e($row['key']) ?>/hoch">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button class="btn btn--small btn--ghost" type="submit">Nach oben</button>
            </form>
            <?php endif; ?>
            <?php if ($index < count($rows) - 1) : ?>
            <form method="post" action="/einstellungen/kontexte/<?= e($row['key']) ?>/runter">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button class="btn btn--small btn--ghost" type="submit">Nach unten</button>
            </form>
            <?php endif; ?>
            <form method="post" action="/einstellungen/kontexte/<?= e($row['key']) ?>/entfernen">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button class="btn btn--small btn--ghost btn--danger" type="submit">Löschen</button>
            </form>
        </div>
    </section>
    <?php endforeach; ?>

    <h2>Neuer Kontext</h2>
    <form method="post" action="/einstellungen/kontexte" class="card">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <div class="field">
            <label for="new-label">Bezeichnung</label>
            <input class="input" id="new-label" name="label" type="text" maxlength="80" required>
        </div>
        <fieldset class="field swatches">
            <legend>Farbe</legend>
            <div class="swatches__row">
                <?php foreach ($palette as $key => $color) : ?>
                <label class="swatch src-<?= e($key) ?>">
                    <input type="radio" name="color" value="<?= e($key) ?>"<?= $key === 'blue' ? ' checked' : '' ?>>
                    <span class="swatch__chip"></span>
                    <span class="visually-hidden"><?= e($color['label']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="actions"><button class="btn" type="submit">Anlegen</button></div>
    </form>
</main>
