<?php
/** @var string $csrf */
/** @var string $username */
/** @var int $minLength */
/** @var string $secret */
/** @var string|null $qr */
/** @var list<string> $errors */
/** @var list<string> $recoveryCodes */
?>
<main class="auth-card card">
    <h1>Einrichten</h1>
    <p class="lead">Benutzer und Authenticator-App. Der Zugang entsteht erst nach einem gültigen Code. Der Name in der App ist nur eine Bezeichnung.</p>
    <p class="muted">Eine Konfigurationsdatei gibt es noch nicht.</p>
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
    <p>
        <span class="muted">Schlüssel</span>
        <code class="secret"><?= e($secret) ?></code>
    </p>
    <form method="post" action="/einrichten/konto" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <div class="field">
            <label for="account-user">Benutzername</label>
            <input class="input" id="account-user" name="username" type="text" value="<?= e($username) ?>" autocomplete="off" required autofocus>
        </div>
        <div class="field">
            <label for="account-password">Passwort</label>
            <input class="input" id="account-password" name="password" type="password" autocomplete="new-password" required>
            <span class="muted">Mindestens <?= e((string) $minLength) ?> Zeichen.</span>
        </div>
        <h2>Wiederherstellungscodes</h2>
        <ul class="code-list">
            <?php foreach ($recoveryCodes as $recoveryCode) : ?>
            <li><code class="secret"><?= e($recoveryCode) ?></code></li>
            <?php endforeach; ?>
        </ul>
        <p><a class="btn btn--quiet" href="/einrichten/codes.txt">Herunterladen als .txt</a></p>
        <div class="field">
            <label for="totp-code">Code</label>
            <input class="input input--code" id="totp-code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" required>
        </div>
        <label class="check">
            <input type="checkbox" name="codes_saved" value="1">
            Ich habe die Codes gesichert
        </label>
        <button class="btn btn--block" type="submit" name="codes_action" value="save">Codes sichern und abschließen</button>
        <button class="btn btn--block btn--quiet" type="submit" name="codes_action" value="skip">Überspringen – im Notfall nutze ich den Datei-Reset</button>
    </form>
</main>
