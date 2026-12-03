<?php
/** @var string $csrf */
/** @var list<array<string, mixed>> $devices */
/** @var int $minLength */
/** @var array{type: string, message: string}|null $flash */
/** @var array{url: string, user: string, password: string}|null $cron */
/** @var array{at: string, trigger: string}|null $heartbeat */
/** @var bool $canDetach */
/** @var bool $shortcutEnabled */
?>
<main class="page page--narrow">
    <h1>Sicherheit</h1>
    <?php if ($flash !== null) : ?>
    <div class="notice notice--<?= e($flash['type'] === 'ok' ? 'ok' : 'error') ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <h2>Tastatur</h2>
    <form method="post" action="/einstellungen/sicherheit/tastatur" class="card">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <label class="check">
            <input type="checkbox" name="capture_shortcut" value="1"<?= $shortcutEnabled ? ' checked' : '' ?>>
            Taste f öffnet Festhalten
        </label>
        <div class="actions"><button class="btn" type="submit">Speichern</button></div>
    </form>

    <h2>Passwort ändern</h2>
    <form method="post" action="/einstellungen/sicherheit/passwort" class="card">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <div class="field">
            <label for="pw-current">Aktuelles Passwort</label>
            <input class="input" id="pw-current" name="current" type="password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label for="pw-new">Neues Passwort (mindestens <?= e($minLength) ?> Zeichen)</label>
            <input class="input" id="pw-new" name="new" type="password" autocomplete="new-password" minlength="<?= e($minLength) ?>" required>
        </div>
        <div class="field">
            <label for="pw-confirm">Neues Passwort wiederholen</label>
            <input class="input" id="pw-confirm" name="confirm" type="password" autocomplete="new-password" minlength="<?= e($minLength) ?>" required>
        </div>
        <div class="actions"><button class="btn" type="submit">Passwort ändern</button></div>
    </form>

    <h2>Hintergrundaufgaben</h2>
    <?php if ($heartbeat === null) : ?>
    <p>Bisher kein Lauf.</p>
    <?php else : ?>
    <p>Zuletzt <?= e($heartbeat['at']) ?> über <?= e($heartbeat['trigger']) ?>.</p>
    <?php endif; ?>
    <p class="muted">Push und Kalenderabruf sind pünktlich nur mit einem echten Cron-Aufruf. Ein angemeldeter Seitenaufruf startet die Aufträge frühestens alle fünf Minuten, nachdem die Antwort raus ist.<?php if (!$canDetach) : ?> Dieser Server kann das nach dem Seitenaufruf nicht. Dafür den Cron-Zugang unten anlegen.<?php endif; ?></p>

    <h2>Cron-Zugang</h2>
    <p class="muted">Erzeugt einen neuen Zugang. Der bisherige gilt sofort nicht mehr.</p>
    <?php if ($cron !== null) : ?>
    <div class="notice notice--ok" role="status">
        <p>Diese Angaben gibt es nur dieses eine Mal.</p>
        <p><span class="muted">Adresse</span><code class="secret"><?= e($cron['url']) ?></code></p>
        <p><span class="muted">Benutzer</span><code class="secret"><?= e($cron['user']) ?></code></p>
        <p><span class="muted">Passwort</span><code class="secret"><?= e($cron['password']) ?></code></p>
    </div>
    <?php endif; ?>
    <form method="post" action="/einstellungen/sicherheit/cron" class="card">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <div class="field">
            <label for="cron-password">Passwort zur Bestätigung</label>
            <input class="input" id="cron-password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <div class="actions"><button class="btn" type="submit">Cron-Zugang neu erzeugen</button></div>
    </form>

    <h2>Gemerkte Geräte</h2>
    <p class="muted">Auf diesen Geräten ist nach dem Passwort kein Code nötig. Entfernte Geräte fragen beim nächsten Anmelden wieder nach dem Code.</p>
    <?php if ($devices === []) : ?>
    <p class="card muted">Kein Gerät gemerkt.</p>
    <?php else : ?>
    <ul class="tasks linklist">
        <?php foreach ($devices as $device) : ?>
        <li class="task">
            <span class="task__title"><?= e($device['label']) ?> <span class="muted small">zuletzt <?= e($device['lastSeen']) ?> · gültig bis <?= e($device['expires']) ?></span></span>
            <form method="post" action="/einstellungen/sicherheit/geraete/<?= e($device['id']) ?>/entfernen">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button class="btn btn--small btn--ghost btn--danger" type="submit">Entfernen</button>
            </form>
        </li>
        <?php endforeach; ?>
    </ul>
    <form method="post" action="/einstellungen/sicherheit/geraete/alle/entfernen" data-confirm="Alle gemerkten Geräte entfernen?">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <button class="btn btn--small btn--ghost btn--danger" type="submit">Alle entfernen</button>
    </form>
    <?php endif; ?>
</main>
<script type="module" src="<?= e(\App\Core\Assets::shared()->url('/assets/js/confirm.js')) ?>"></script>
