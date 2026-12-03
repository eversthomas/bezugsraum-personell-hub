<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\CronCredentials;
use App\Core\CronCredentialStore;
use App\Core\CronHeartbeat;
use App\Core\Crypto;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Time;
use App\Core\View;
use App\Install\TotpQr;

final class SecurityController
{
    private const BASE = '/einstellungen/sicherheit';

    public function __construct(
        private readonly AuthService $auth,
        private readonly View $view,
        private readonly Csrf $csrf,
        private readonly Session $session,
        private readonly CronCredentialStore $cronCredentials,
        private readonly string $appUrl,
        private readonly CaptureShortcut $shortcut,
        private readonly TotpVerifier $totp,
        private readonly TotpQr $qr,
        private readonly Crypto $crypto,
        private readonly ?CronHeartbeat $heartbeat = null,
    ) {
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $flash = $this->session->get('flash');
        $this->session->remove('flash');
        $reveal = $this->session->get('cron_reveal');
        $this->session->remove('cron_reveal');
        $devices = [];
        foreach ($this->auth->trustedDevices() as $device) {
            $devices[] = [
                'id' => (int) $device['id'],
                'label' => (string) $device['device_label'],
                'lastSeen' => Time::berlin((string) $device['last_seen_at']),
                'expires' => Time::berlin((string) $device['expires_at'], 'd.m.Y'),
            ];
        }

        return Response::html($this->view->render('security/index', [
            'title' => 'Sicherheit',
            'bodyClass' => 'app',
            'shell' => true,
            'active' => 'sicherheit',
            'csrf' => $this->csrf->token(),
            'devices' => $devices,
            'minLength' => AuthService::MIN_PASSWORD_LENGTH,
            'flash' => is_array($flash) ? $flash : null,
            'cron' => $this->cronReveal($reveal),
            'heartbeat' => $this->heartbeatView(),
            'canDetach' => function_exists('fastcgi_finish_request'),
            'shortcutEnabled' => $this->shortcut->enabled(),
            'recoveryLeft' => $this->auth->recoveryRemaining(),
            'pendingCodes' => $this->pendingCodes(),
            'offerTotp' => $this->session->get('offer_totp') === 1,
            'totpSecret' => $this->totpOfferSecret(),
            'totpQr' => $this->totpOfferQr(),
            'resetKeptFiles' => $this->session->get('reset_kept_files') === 1,
            'codesSaved' => $this->session->get('recovery_saved') === 1,
        ]));
    }

    /** @param array<string, string> $params */
    public function issueCodes(Request $request, array $params = []): Response
    {
        try {
            $this->auth->requirePassword($request, $request->input('password'));
        } catch (\InvalidArgumentException $e) {
            return $this->back('error', $e->getMessage());
        }
        $this->session->remove('recovery_saved');
        $this->session->set('recovery_pending', RecoveryCode::generateSet());

        return Response::redirect(self::BASE);
    }

    /** @param array<string, string> $params */
    public function keepCodes(Request $request, array $params = []): Response
    {
        $codes = $this->pendingCodes();
        if ($codes === [] || $request->input('codes_saved') !== '1') {
            return $this->back('error', 'Bitte bestätigen, dass die Codes gesichert sind.');
        }
        $this->auth->replaceRecoveryCodes($codes);
        $this->session->remove('recovery_pending');
        $this->session->remove('recovery_saved');
        $this->session->remove('reset_kept_files');

        return $this->back('ok', 'Neue Codes gespeichert. Die bisherigen gelten nicht mehr.');
    }

    /** @param array<string, string> $params */
    public function dismissCodes(Request $request, array $params = []): Response
    {
        $this->session->remove('recovery_pending');
        $this->session->remove('recovery_saved');
        $this->session->remove('reset_kept_files');

        return Response::redirect(self::BASE);
    }

    /** @param array<string, string> $params */
    public function downloadCodes(Request $request, array $params = []): Response
    {
        $codes = $this->pendingCodes();
        if ($codes === []) {
            return Response::notFound();
        }
        $body = "Wiederherstellungscodes Personal Hub\nJeder Code gilt einmal.\n\n" . implode("\n", $codes) . "\n";

        return new Response(200, $body, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="wiederherstellungscodes.txt"',
        ]);
    }

    /** @param array<string, string> $params */
    public function confirmTotp(Request $request, array $params = []): Response
    {
        $secret = $this->session->get('totp_new_secret');
        if (!is_string($secret) || $secret === '') {
            return $this->back('error', 'Bitte die Einrichtung neu beginnen.');
        }
        $gate = $this->auth->resetGate($request);
        if ($gate === null) {
            return $this->back('error', 'Zu viele Versuche. Bitte in 15 Minuten erneut versuchen.');
        }
        if ($this->totp->verify($secret, $request->input('code'), time()) === null) {
            $this->auth->noteFailure($gate[0], $gate[1]);

            return $this->back('error', 'Der Code stimmt nicht.');
        }
        $this->auth->noteSuccess($gate[0], $gate[1]);
        $this->auth->replaceTotp($this->crypto->encrypt($secret));
        $this->session->remove('offer_totp');
        $this->session->remove('totp_new_secret');

        return $this->back('ok', 'Authenticator neu eingerichtet. Der bisherige gilt nicht mehr.');
    }

    /** @param array<string, string> $params */
    public function saveShortcut(Request $request, array $params = []): Response
    {
        $this->shortcut->save($request->input('capture_shortcut') === '1');

        return $this->back('ok', 'Tastatur gespeichert.');
    }

    /** @param array<string, string> $params */
    public function regenerateCron(Request $request, array $params = []): Response
    {
        if (!$this->auth->confirmPassword($request, $request->input('password'))) {
            return $this->back('error', 'Das Passwort stimmt nicht.');
        }
        $credentials = CronCredentials::generate($this->appUrl);
        $this->cronCredentials->save($credentials);
        $this->session->set('cron_reveal', [
            'url' => $credentials->url,
            'user' => $credentials->user,
            'password' => $credentials->password,
        ]);

        return Response::redirect(self::BASE);
    }

    /**
     * @return array{at: string, trigger: string}|null
     */
    private function heartbeatView(): ?array
    {
        if ($this->heartbeat === null) {
            return null;
        }
        $read = $this->heartbeat->read();
        if ($read === null) {
            return null;
        }

        return [
            'at' => Time::berlin(gmdate('Y-m-d H:i:s', $read['at'])),
            'trigger' => $read['trigger'] === 'request' ? 'Seitenaufruf' : 'Cron',
        ];
    }

    /**
     * @return array{url: string, user: string, password: string}|null
     */
    private function cronReveal(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }
        foreach (['url', 'user', 'password'] as $key) {
            if (!is_string($value[$key] ?? null) || $value[$key] === '') {
                return null;
            }
        }

        return [
            'url' => $value['url'],
            'user' => $value['user'],
            'password' => $value['password'],
        ];
    }

    /** @param array<string, string> $params */
    public function changePassword(Request $request, array $params = []): Response
    {
        if ($request->input('new') !== $request->input('confirm')) {
            return $this->back('error', 'Die beiden neuen Passwörter stimmen nicht überein.');
        }
        try {
            $this->auth->changePassword($request, $request->input('current'), $request->input('new'));
        } catch (\InvalidArgumentException $e) {
            return $this->back('error', $e->getMessage());
        }
        $this->csrf->rotate();

        return $this->back('ok', 'Passwort geändert. Alle gemerkten Geräte wurden abgemeldet.');
    }

    /** @param array<string, string> $params */
    public function revoke(Request $request, array $params): Response
    {
        $ok = $this->auth->revokeDevice((int) $params['id']);

        return $this->back($ok ? 'ok' : 'error', $ok ? 'Gerät entfernt. Es braucht beim nächsten Mal wieder den Code.' : 'Gerät nicht gefunden.');
    }

    /** @param array<string, string> $params */
    public function revokeAll(Request $request, array $params = []): Response
    {
        $this->auth->revokeAllDevices();

        return $this->back('ok', 'Alle gemerkten Geräte wurden entfernt.');
    }

    /** @return list<string> */
    private function pendingCodes(): array
    {
        $codes = $this->session->get('recovery_pending');
        if (!is_array($codes)) {
            return [];
        }
        $clean = [];
        foreach ($codes as $code) {
            if (is_string($code) && RecoveryCode::normalize($code, RecoveryCode::LOGIN_GROUPS) !== null) {
                $clean[] = $code;
            }
        }

        return $clean;
    }

    private function totpOfferSecret(): string
    {
        if ($this->session->get('offer_totp') !== 1) {
            return '';
        }
        $current = $this->session->get('totp_new_secret');
        if (is_string($current) && $current !== '') {
            return $current;
        }
        $secret = $this->totp->generateSecret();
        $this->session->set('totp_new_secret', $secret);

        return $secret;
    }

    private function totpOfferQr(): ?string
    {
        $secret = $this->session->get('totp_new_secret');
        if (!is_string($secret) || $secret === '') {
            return null;
        }
        try {
            return $this->qr->dataUri($this->totp->provisioningUri($secret, 'hub', 'Personal Hub'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function back(string $type, string $message): Response
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);

        return Response::redirect(self::BASE);
    }
}
