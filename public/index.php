<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Kernel;
use App\Core\PageCron;
use App\Core\Request;
use App\Core\Response;
use App\Core\SecurityHeaders;

$root = dirname(__DIR__);
header_remove('X-Powered-By');

try {
    require $root . '/vendor/autoload.php';

    if (!is_file($root . '/config/config.php')) {
        (new App\Install\InstallerApp($root))->handle(Request::fromGlobals())->send();

        return;
    }

    foreach (['install-code.txt', 'install-attempts.txt'] as $name) {
        $leftover = $root . '/storage/' . $name;
        if (is_file($leftover)) {
            unlink($leftover);
        }
    }

    $request = Request::fromGlobals();
    $kernel = new Kernel($root, Config::fromFile($root . '/config/config.php'));
    $kernel->boot(require $root . '/config/modules.php');
    $armed = false;
    if (function_exists('fastcgi_finish_request')) {
        try {
            $armed = (new PageCron())->armed($kernel, $request);
        } catch (Throwable) {
            $armed = false;
        }
    }
    $kernel->handle($request)->send();
    if ($armed) {
        try {
            $kernel->container()->get(App\Core\Session::class)->release();
            fastcgi_finish_request();
            $kernel->container()->get(App\Core\CronRunner::class)->run('request');
        } catch (Throwable) {
            // Die Antwort ist schon raus. Ein fehlender Nachlauf darf nichts mehr ausgeben.
        }
    }
} catch (Throwable) {
    // Nicht startfähig (z. B. Konfiguration fehlt): neutrale Antwort ohne Details.
    $fallback = new Response(500, "Interner Fehler\n", ['Content-Type' => 'text/plain; charset=utf-8']);
    if (class_exists(SecurityHeaders::class)) {
        $fallback = SecurityHeaders::apply($fallback, false);
    } else {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
    $fallback->send();
}
