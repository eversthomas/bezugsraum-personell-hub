<?php
/** @var string $csrf */
/** @var list<string> $errors */
?>
<main class="auth-card card">
    <h1>Zugang zurücksetzen</h1>
    <p class="lead">Den Code findest du in storage/reset-code.txt auf deinem Webspace.</p>
    <?php if ($errors !== []) : ?>
    <ul class="alert" role="alert">
        <?php foreach ($errors as $error) : ?>
        <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <form method="post" action="/login/zuruecksetzen" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <div class="field">
            <label for="reset-code">Code</label>
            <input class="input input--code" id="reset-code" name="reset_code" type="text" autocapitalize="none" spellcheck="false" maxlength="14" required autofocus>
        </div>
        <button class="btn btn--block" type="submit">Weiter</button>
    </form>
    <p class="muted auth-card__back"><a href="/login">Zurück zur Anmeldung</a></p>
</main>
