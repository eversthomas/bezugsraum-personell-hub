<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Crypto;

/**
 * Prüft und ersetzt Wiederherstellungscodes. Der Klartext verlässt diese Klasse nicht Richtung Datenbank.
 */
final class RecoveryCodeService
{
    public const PURPOSE = 'recovery-code';

    /** @var \Closure(): int */
    private \Closure $clock;

    public function __construct(
        private readonly RecoveryCodeRepository $codes,
        private readonly Crypto $crypto,
        ?\Closure $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function remaining(): int
    {
        return $this->codes->remaining();
    }

    public function issued(): bool
    {
        return $this->codes->issued();
    }

    public function hash(string $canonical): string
    {
        return $this->crypto->hmac(self::PURPOSE, $canonical);
    }

    /** @param list<string> $codes bereits normalisiert */
    public function replace(array $codes): void
    {
        $now = gmdate('Y-m-d H:i:s', ($this->clock)());
        $this->codes->replace(array_map($this->hash(...), $codes), $now);
    }

    public function redeem(string $input): bool
    {
        $canonical = RecoveryCode::normalize($input, RecoveryCode::LOGIN_GROUPS);
        if ($canonical === null) {
            return false;
        }

        return $this->codes->consume($this->hash($canonical), gmdate('Y-m-d H:i:s', ($this->clock)()));
    }
}
