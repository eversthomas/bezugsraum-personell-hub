<?php
/** @var string $csrf */
/** @var list<string> $errors */
/** @var string $secret */
/** @var string|null $qr */
/** @var list<string> $codes */
?>
<main class="auth-card card">
    <h1>Zugang zurücksetzen</h1>
    <p class="lead">Neues Passwort, neuer Authenticator, auf Wunsch neue Wiederherstellungscodes. Gespeichert wird erst am Ende.</p>
    <p class="muted">Zum Beispiel Google Authenticator, Microsoft Authenticator, 2FAS oder Bitwarden. Synchronisierung oder Sicherung in der App einschalten.</p>
    <?php if ($errors !== []) : ?>
    <ul class="alert" role="alert">
        <?php foreach ($errors as $error) : ?>
        <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($qr !== null) : ?>
    <img class="qr" src="<?= e($qr) ?>" alt="QR-Code für den zweiten Faktor" width="220" height="220">
    <?php endif; ?>
    <?php if ($secret !== '') : ?>
    <p><span class="muted">Schlüssel</span> <code class="secret"><?= e($secret) ?></code></p>
    <?php endif; ?>
    <h2>Wiederherstellungscodes</h2>
    <ul class="code-list">
        <?php foreach ($codes as $code) : ?>
        <li><code class="secret"><?= e($code) ?></code></li>
        <?php endforeach; ?>
    </ul>
    <p><a class="btn btn--quiet" href="/login/zuruecksetzen/codes.txt">Herunterladen als .txt</a></p>
    <form method="post" action="/login/zuruecksetzen/abschliessen" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <div class="field">
            <label for="reset-password">Neues Passwort</label>
            <input class="input" id="reset-password" name="password" type="password" autocomplete="new-password" required>
            <span class="muted">Mindestens 12 Zeichen.</span>
        </div>
        <div class="field">
            <label for="reset-confirm">Passwort wiederholen</label>
            <input class="input" id="reset-confirm" name="confirm" type="password" autocomplete="new-password" required>
        </div>
        <div class="field">
            <label for="reset-totp">Bestätigungscode</label>
            <input class="input input--code" id="reset-totp" name="code" type="text" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required>
        </div>
        <label class="check">
            <input type="checkbox" name="codes_saved" value="1">
            Ich habe die Codes gesichert
        </label>
        <button class="btn btn--block" type="submit" name="codes_action" value="save">Codes sichern und Zugang speichern</button>
        <button class="btn btn--block btn--quiet" type="submit" name="codes_action" value="skip">Überspringen – im Notfall nutze ich den Datei-Reset</button>
    </form>
</main>
