<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\SettingsRepository;

/**
 * Einzeltaste f für Festhalten. Standard an, in den Einstellungen abschaltbar (WCAG 2.1.4).
 */
final class CaptureShortcut
{
    public const KEY = 'capture_shortcut';

    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function enabled(): bool
    {
        return $this->settings->get(self::KEY, true) !== false;
    }

    public function save(bool $enabled): void
    {
        $this->settings->set(self::KEY, $enabled);
    }
}
