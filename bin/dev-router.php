<?php

declare(strict_types=1);

/**
 * Lokaler Router, wenn der Dokumentenstamm der Projektordner ist.
 * Aufruf: php -S 127.0.0.1:8080 -t . bin/dev-router.php
 * Auf dem Server gilt die .htaccess. Dieses Skript liegt in bin/ und ist dort gesperrt.
 */

$root = dirname(__DIR__);
$public = $root . '/public';
$path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
if ($path === '' || str_contains($path, '..')) {
    $path = '/';
}

$blocked = preg_match('#(^|/)\.#', $path) === 1
    || preg_match('#^/(src|config|storage|bin|templates|migrations|vendor|tests|docs)(/|$)#', $path) === 1
    || preg_match('#^/(composer\.(json|lock)|README\.md|CHANGELOG\.md|LICENSE|THIRD-PARTY-NOTICES\.md|phpstan\.neon|phpunit\.xml)$#i', $path) === 1;
if ($blocked) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    echo "Gesperrt\n";

    return;
}

$file = $public . $path;
if ($path !== '/' && is_file($file)) {
    $types = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'woff2' => 'font/woff2',
        'webmanifest' => 'application/manifest+json',
        'txt' => 'text/plain; charset=utf-8',
        'html' => 'text/html; charset=utf-8',
    ];
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (isset($types[$extension])) {
        header('Content-Type: ' . $types[$extension]);
    }
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    readfile($file);

    return;
}

$_SERVER['DOCUMENT_ROOT'] = $root;
require $public . '/index.php';
