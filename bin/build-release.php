<?php

declare(strict_types=1);

use App\Core\ReleaseBuilder;
use App\Core\ReleaseTag;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/Core/ReleaseTag.php';

$plan = false;
$tagArg = $argv[1] ?? '';
if ($tagArg === '--plan') {
    $plan = true;
    $tagArg = $argv[2] ?? '';
}
if ($tagArg === '') {
    fwrite(STDERR, "Aufruf: php bin/build-release.php vX.Y.Z oder vX.Y.Z-rc.N\n");
    exit(1);
}

try {
    $tag = ReleaseTag::parse($tagArg);
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

if ($plan) {
    echo $tag->toEnv();
    exit(0);
}

require dirname(__DIR__) . '/src/Core/ReleaseBuilder.php';

try {
    $built = (new ReleaseBuilder(dirname(__DIR__)))->build($tag, dirname(__DIR__) . '/build');
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

echo 'Fertig: ' . $built['zip'] . "\n";
echo 'Prüfsumme: ' . $built['sha256'] . "\n";
