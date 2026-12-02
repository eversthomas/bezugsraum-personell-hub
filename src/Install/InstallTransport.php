<?php

declare(strict_types=1);

namespace App\Install;

use App\Core\Request;

/**
 * Die Einrichtung läuft über HTTPS. http:// gilt nur für den lokalen Rechner.
 * Hinter einem Proxy zählen X-Forwarded-Proto und weitere HTTPS-Angaben,
 * damit die Prüfung kein falsches Rot zeigt. Die laufende Anwendung entscheidet das später über app.trust_proxy.
 */
final class InstallTransport
{
    public function isSecure(Request $request): bool
    {
        if ($request->isHttps(false)) {
            return true;
        }
        $scheme = $request->server['REQUEST_SCHEME'] ?? '';
        if (is_string($scheme) && strtolower($scheme) === 'https') {
            return true;
        }
        $proto = $request->server['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (is_string($proto) && $this->firstToken($proto) === 'https') {
            return true;
        }
        foreach (['HTTP_X_FORWARDED_SSL', 'HTTP_FRONT_END_HTTPS'] as $key) {
            $value = $request->server[$key] ?? '';
            if (is_string($value) && strtolower($value) === 'on') {
                return true;
            }
        }

        return false;
    }

    public function allows(Request $request): bool
    {
        if ($this->isSecure($request)) {
            return true;
        }
        $host = $this->requestHost($request);
        if ($host !== '') {
            return self::isLocalName($host);
        }

        return $request->ip() === '' || self::isLocalName($request->ip());
    }

    public static function isLocalName(string $host): bool
    {
        $name = strtolower(trim($host));
        if (str_starts_with($name, '[')) {
            $end = strpos($name, ']');
            $name = $end === false ? substr($name, 1) : substr($name, 1, $end - 1);
        } elseif (substr_count($name, ':') === 1) {
            $name = explode(':', $name, 2)[0];
        }

        return in_array($name, ['localhost', '127.0.0.1', '::1'], true);
    }

    public static function allowsHttpUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'http') {
            return true;
        }
        if (!isset($parts['host']) || $parts['host'] === '') {
            return false;
        }

        return self::isLocalName($parts['host']);
    }

    private function requestHost(Request $request): string
    {
        $host = $request->server['HTTP_HOST'] ?? '';

        return is_string($host) ? $host : '';
    }

    private function firstToken(string $value): string
    {
        return strtolower(trim(explode(',', $value)[0]));
    }
}
