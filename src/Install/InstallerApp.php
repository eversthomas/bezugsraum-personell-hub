<?php

declare(strict_types=1);

namespace App\Install;

use App\Auth\TotpVerifier;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\SecurityHeaders;
use App\Core\Session;
use App\Core\View;

/**
 * Läuft nur, solange config/config.php fehlt. Darf eine Sitzung öffnen.
 */
final class InstallerApp
{
    public function __construct(
        private readonly string $root,
        private readonly ?Session $session = null,
        private readonly ?DatabaseProbe $probe = null,
        private readonly ?InstallFinisher $finisher = null,
        private readonly ?SystemCheck $check = null,
    ) {
    }

    public function handle(Request $request): Response
    {
        $transport = new InstallTransport();
        $secure = $transport->isSecure($request);
        $session = $this->session ?? new Session($this->root . '/storage/sessions', $secure);
        $controller = new InstallController(
            $this->check ?? new SystemCheck($this->root),
            $session,
            new Csrf($session),
            new View($this->root . '/templates'),
            new InstallDraft($session),
            $this->probe ?? new DatabaseProbe(),
            $this->finisher ?? new InstallFinisher($this->root, new DefaultInstallActions($this->root)),
            new TotpVerifier(),
            new TotpQr(),
            $this->root,
        );

        return SecurityHeaders::apply($controller->handle($request), $secure);
    }
}
