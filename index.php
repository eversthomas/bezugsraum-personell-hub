<?php

declare(strict_types=1);

http_response_code(503);
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Einrichten</title>
</head>
<body>
    <h1>Einrichten</h1>
    <p>Diese Seite braucht die Apache-Erweiterung mod_rewrite. Bitte beim Hoster einschalten und die Seite neu laden. Ohne sie bleibt der Projektordner geschlossen, damit keine internen Dateien ausgeliefert werden.</p>
</body>
</html>
