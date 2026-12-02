<?php
/** @var list<App\Install\CheckLine> $lines */
/** @var bool $ready */
?>
<main class="auth-card card">
    <h1>Einrichten</h1>
    <p class="lead">Systemprüfung. Rot hält an, Gelb ist ein Hinweis.</p>
    <ul class="check">
        <?php foreach ($lines as $line) : ?>
        <li class="check__row check__row--<?= e($line->level) ?>">
            <div class="check__head">
                <span><?= e($line->label) ?></span>
                <span class="badge badge--<?= e($line->level === 'green' ? 'ok' : ($line->level === 'red' ? 'bad' : 'warn')) ?>"><?= e($line->level === 'green' ? 'In Ordnung' : ($line->level === 'red' ? 'Stoppt' : 'Hinweis')) ?></span>
            </div>
            <?php if ($line->detail !== '') : ?>
            <p class="check__detail"><?= e($line->detail) ?></p>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($ready) : ?>
    <p><a class="btn" href="/einrichten/datenbank">Weiter</a></p>
    <?php else : ?>
    <p>Rote Zeilen zuerst beheben, dann die Seite neu laden.</p>
    <?php endif; ?>
</main>
