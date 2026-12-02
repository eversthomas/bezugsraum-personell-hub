<?php

declare(strict_types=1);

namespace App\Install;

/**
 * Eine Zeile der Systemprüfung. Rot hält die Einrichtung an, Gelb nicht.
 */
final class CheckLine
{
    public const GREEN = 'green';
    public const YELLOW = 'yellow';
    public const RED = 'red';

    public function __construct(
        public readonly string $label,
        public readonly string $level,
        public readonly string $detail,
    ) {
    }
}
