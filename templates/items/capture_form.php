<?php
/** @var string $csrf */
/** @var string $prefill */
/** @var string $origin */
$icon = static function (string $name): string {
    return '<svg class="icon" aria-hidden="true"><use href="#icon-' . e($name) . '"></use></svg>';
};
?>
<form method="post" action="/erfassen" class="capture" id="erfassen" data-capture>
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="origin" value="<?= e($origin ?? 'text') ?>" data-capture-origin>
    <div class="capturefield">
        <label class="visually-hidden" for="capture-text">Text</label>
        <textarea class="capturefield__text" id="capture-text" name="text" rows="3" maxlength="10000" placeholder="Was geht dir durch den Kopf?" required data-capture-text><?= e($prefill ?? '') ?></textarea>
        <div class="capturefield__tools">
            <button type="button" class="iconbtn" data-capture-voice aria-label="Sprechen" title="Tastatur öffnen und das Mikrofon der Tastatur zum Diktieren nutzen"><?= $icon('mic') ?></button>
            <button type="button" class="iconbtn" data-capture-photo aria-label="Foto"><?= $icon('camera') ?></button>
        </div>
    </div>
    <input type="file" accept="image/*" capture="environment" class="visually-hidden" tabindex="-1" aria-hidden="true" data-capture-file>
    <noscript><button class="btn" type="submit">Speichern</button></noscript>
</form>
