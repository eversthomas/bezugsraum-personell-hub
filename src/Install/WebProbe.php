<?php

declare(strict_types=1);

namespace App\Install;

/**
 * Kurzer Abruf der eigenen Adresse für die Systemprüfung.
 * Unter PHPUnit wird nichts angefragt, damit die Tests kein Netz brauchen.
 */
final class WebProbe
{
    /** @var (callable(string): (?array{status: int, headers: array<string, string>, body: string}))|null */
    private $fetch;

    /**
     * @param (callable(string): (?array{status: int, headers: array<string, string>, body: string}))|null $fetch
     */
    public function __construct(?callable $fetch = null)
    {
        $this->fetch = $fetch;
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}|null
     */
    public function fetch(string $url): ?array
    {
        if ($this->fetch !== null) {
            return ($this->fetch)($url);
        }
        if (defined('PHPUNIT_COMPOSER_INSTALL') || !function_exists('curl_init')) {
            return null;
        }

        $handle = curl_init($url);
        if ($handle === false) {
            return null;
        }
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_NOBODY => false,
            CURLOPT_TIMEOUT => 2,
            CURLOPT_CONNECTTIMEOUT_MS => 400,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_MAXFILESIZE => 65536,
        ]);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
        if (!is_string($raw) || $status === 0) {
            return null;
        }
        $headerBlob = substr($raw, 0, $headerSize);
        $body = substr($raw, $headerSize, 8192);
        $headers = [];
        foreach (preg_split("/\r\n|\n|\r/", $headerBlob) ?: [] as $line) {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
        }

        return ['status' => $status, 'headers' => $headers, 'body' => $body];
    }
}
