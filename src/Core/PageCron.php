<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Contracts\AuthenticatorInterface;

/**
 * Startet die Cron-Aufträge nach einer ausgelieferten, angemeldeten GET-Antwort.
 * Frühestens alle fünf Minuten, und nur wenn der Server die Antwort vorher abschließen kann.
 */
final class PageCron
{
    public const INTERVAL_SECONDS = 300;

    public function shouldStart(bool $authenticated, string $method, string $path, bool $due, bool $canDetach): bool
    {
        return $authenticated
            && $due
            && $canDetach
            && $method === 'GET'
            && !str_starts_with($path, '/cron');
    }

    public function armed(Kernel $kernel, Request $request): bool
    {
        $canDetach = function_exists('fastcgi_finish_request');
        if (!$this->shouldStart(true, $request->method, $request->path, true, $canDetach)) {
            return false;
        }
        $auth = $kernel->container()->get(AuthenticatorInterface::class);
        if (!$auth->isAuthenticated($request)) {
            return false;
        }
        $heartbeat = $kernel->container()->get(CronHeartbeat::class);

        return $this->shouldStart(true, $request->method, $request->path, $heartbeat->due(time(), self::INTERVAL_SECONDS), true);
    }
}
