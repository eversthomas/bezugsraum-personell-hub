<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Config;
use App\Core\Container;
use App\Core\Contracts\AuthenticatorInterface;
use App\Core\Contracts\ModuleInterface;
use App\Core\CronCredentialStore;
use App\Core\CronHeartbeat;
use App\Core\Crypto;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Logger;
use App\Core\Router;
use App\Core\Session;
use App\Core\SettingsRepository;
use App\Core\View;
use App\Install\TotpQr;

final class Module implements ModuleInterface
{
    public function services(Container $container): void
    {
        $container->set(UserRepository::class, fn (Container $c): UserRepository => new UserRepository($c->get(Db::class)));
        $container->set(LoginAttemptRepository::class, fn (Container $c): LoginAttemptRepository => new LoginAttemptRepository($c->get(Db::class)));
        $container->set(TrustedDeviceRepository::class, fn (Container $c): TrustedDeviceRepository => new TrustedDeviceRepository($c->get(Db::class)));
        $container->set(TotpVerifier::class, fn (): TotpVerifier => new TotpVerifier());
        $container->set(RecoveryCodeRepository::class, fn (Container $c): RecoveryCodeRepository => new RecoveryCodeRepository($c->get(Db::class)));
        $container->set(RecoveryCodeService::class, fn (Container $c): RecoveryCodeService => new RecoveryCodeService(
            $c->get(RecoveryCodeRepository::class),
            $c->get(Crypto::class),
        ));
        $container->set(AccessReset::class, fn (Container $c): AccessReset => new AccessReset(
            dirname(__DIR__, 2) . '/storage',
            $c->get(SettingsRepository::class),
            $c->get(Logger::class),
        ));
        $container->set(AuthService::class, fn (Container $c): AuthService => new AuthService(
            $c->get(UserRepository::class),
            $c->get(LoginAttemptRepository::class),
            $c->get(TrustedDeviceRepository::class),
            $c->get(TotpVerifier::class),
            $c->get(Crypto::class),
            $c->get(Session::class),
            $c->get(Csrf::class),
            null,
            $c->get(RecoveryCodeService::class),
            $c->get(Logger::class),
            $c->get(Db::class),
        ));
        $container->set(AuthenticatorInterface::class, fn (Container $c): AuthenticatorInterface => $c->get(AuthService::class));
        $container->set(SettingsRepository::class, fn (Container $c): SettingsRepository => new SettingsRepository($c->get(Db::class)));
        $container->set(CaptureShortcut::class, fn (Container $c): CaptureShortcut => new CaptureShortcut($c->get(SettingsRepository::class)));
        $container->get(View::class)->share(
            'captureShortcut',
            static fn (): bool => $container->get(CaptureShortcut::class)->enabled(),
        );
        $container->set(SecurityController::class, fn (Container $c): SecurityController => new SecurityController(
            $c->get(AuthService::class),
            $c->get(View::class),
            $c->get(Csrf::class),
            $c->get(Session::class),
            $c->get(CronCredentialStore::class),
            $c->get(Config::class)->string('app.url'),
            $c->get(CaptureShortcut::class),
            $c->get(TotpVerifier::class),
            new TotpQr(),
            $c->get(Crypto::class),
            $c->get(CronHeartbeat::class),
        ));
        $container->set(AuthController::class, fn (Container $c): AuthController => new AuthController(
            $c->get(AuthService::class),
            $c->get(View::class),
            $c->get(Csrf::class),
            $c->get(AccessReset::class),
            $c->get(Config::class)->bool('app.trust_proxy'),
        ));
        $container->set(AccessResetController::class, fn (Container $c): AccessResetController => new AccessResetController(
            $c->get(AccessReset::class),
            $c->get(AuthService::class),
            $c->get(Session::class),
            $c->get(Csrf::class),
            $c->get(View::class),
            $c->get(TotpVerifier::class),
            new TotpQr(),
            $c->get(Crypto::class),
        ));
    }

    public function routes(Router $router, Container $container): void
    {
        $controller = static fn (): AuthController => $container->get(AuthController::class);

        $router->get('/login', fn ($r, $p) => $controller()->showLogin($r, $p), Router::AUTH_NONE);
        $router->post('/login', fn ($r, $p) => $controller()->login($r, $p), Router::AUTH_NONE);
        $router->get('/login/code', fn ($r, $p) => $controller()->showCode($r, $p), Router::AUTH_NONE);
        $router->post('/login/code', fn ($r, $p) => $controller()->code($r, $p), Router::AUTH_NONE);
        $reset = static fn (): AccessResetController => $container->get(AccessResetController::class);
        $router->get('/login/zuruecksetzen', fn ($r, $p) => $reset()->show($r, $p), Router::AUTH_NONE);
        $router->post('/login/zuruecksetzen', fn ($r, $p) => $reset()->code($r, $p), Router::AUTH_NONE);
        $router->get('/login/zuruecksetzen/codes.txt', fn ($r, $p) => $reset()->download($r, $p), Router::AUTH_NONE);
        $router->post('/login/zuruecksetzen/abschliessen', fn ($r, $p) => $reset()->finish($r, $p), Router::AUTH_NONE);
        $security = static fn (): SecurityController => $container->get(SecurityController::class);
        $router->get('/einstellungen/sicherheit', fn ($r, $p) => $security()->index($r, $p));
        $router->post('/einstellungen/sicherheit/passwort', fn ($r, $p) => $security()->changePassword($r, $p));
        $router->post('/einstellungen/sicherheit/tastatur', fn ($r, $p) => $security()->saveShortcut($r, $p));
        $router->post('/einstellungen/sicherheit/codes', fn ($r, $p) => $security()->issueCodes($r, $p));
        $router->post('/einstellungen/sicherheit/codes/sichern', fn ($r, $p) => $security()->keepCodes($r, $p));
        $router->post('/einstellungen/sicherheit/codes/schliessen', fn ($r, $p) => $security()->dismissCodes($r, $p));
        $router->get('/einstellungen/sicherheit/codes.txt', fn ($r, $p) => $security()->downloadCodes($r, $p));
        $router->post('/einstellungen/sicherheit/totp', fn ($r, $p) => $security()->confirmTotp($r, $p));
        $router->post('/einstellungen/sicherheit/cron', fn ($r, $p) => $security()->regenerateCron($r, $p));
        // 'alle' muss vor {id} stehen, sonst würde es als Kennung gelesen
        $router->post('/einstellungen/sicherheit/geraete/alle/entfernen', fn ($r, $p) => $security()->revokeAll($r, $p));
        $router->post('/einstellungen/sicherheit/geraete/{id}/entfernen', fn ($r, $p) => $security()->revoke($r, $p));
        $router->post('/logout', fn ($r, $p) => $controller()->logout($r, $p), Router::AUTH_REQUIRED);
    }

    public function cronJobs(): array
    {
        return [];
    }

    public function navItems(): array
    {
        return [];
    }
}
