<?php

declare(strict_types=1);

namespace App\Install;

/**
 * Der Dokumentenstamm ist der Projektordner oder public/.
 * Leer gilt als unbekannt und wird durchgelassen (PHP-interner Server, Tests).
 */
final class DocumentRoot
{
    public function matches(string $root, string $documentRoot): bool
    {
        if ($documentRoot === '') {
            return true;
        }
        $project = realpath($root);
        $public = realpath($root . '/public');
        $current = realpath($documentRoot);

        return $current !== false && ($current === $project || ($public !== false && $current === $public));
    }
}
