<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Crypto;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Install\TotpQr;

/**
 * Zurücksetzen über zwei Dateien. Der Code aus der zweiten Datei ist der erste Schritt.
 */
final class AccessResetController
{
    private const CODE = 'reset_code';
    private const SECRET = 'reset_totp_secret';
    private const CODES = 'reset_recovery_codes';

    public function __construct(
        private readonly AccessReset $reset,
        private readonly AuthService $auth,
        private readonly Session $session,
        private readonly Csrf $csrf,
        private readonly View $view,
        private readonly TotpVerifier $totp,
        private readonly TotpQr $qr,
        private readonly Crypto $crypto,
    ) {
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params = []): Response
    {
        if (!$this->reset->open($request)) {
            return Response::notFound();
        }
        if ($this->ready()) {
            return $this->form($request, []);
        }

        return $this->gate([]);
    }

    /** @param array<string, string> $params */
    public function code(Request $request, array $params = []): Response
    {
        if (!$this->reset->open($request)) {
            return Response::notFound();
        }
        $gate = $this->auth->resetGate($request);
        if ($gate === null) {
            return $this->locked();
        }
        if (!$this->reset->matches($request->input('reset_code'))) {
            $this->auth->noteFailure($gate[0], $gate[1]);

            return $this->gate(['Der Code stimmt nicht.'], 401);
        }
        $this->auth->noteSuccess($gate[0], $gate[1]);
        $canonical = RecoveryCode::normalize($request->input('reset_code'), RecoveryCode::RESET_GROUPS);
        $this->session->set(self::CODE, $canonical);
        if (!is_string($this->session->get(self::SECRET)) || $this->session->get(self::SECRET) === '') {
            $this->session->set(self::SECRET, $this->totp->generateSecret());
        }
        $pending = $this->session->get(self::CODES);
        if (!is_array($pending) || $pending === []) {
            $this->session->set(self::CODES, RecoveryCode::generateSet());
        }

        return Response::redirect('/login/zuruecksetzen');
    }

    /** @param array<string, string> $params */
    public function download(Request $request, array $params = []): Response
    {
        if (!$this->reset->open($request) || !$this->ready()) {
            return Response::notFound();
        }

        return $this->downloadResponse($this->plaintext());
    }

    /** @param array<string, string> $params */
    public function finish(Request $request, array $params = []): Response
    {
        if (!$this->reset->open($request) || !$this->ready()) {
            return Response::notFound();
        }
        $gate = $this->auth->resetGate($request);
        if ($gate === null) {
            return $this->locked();
        }
        $stored = $this->session->get(self::CODE);
        if (!is_string($stored) || !$this->reset->matches($stored)) {
            $this->forget();
            $this->auth->noteFailure($gate[0], $gate[1]);

            return $this->gate(['Der Code stimmt nicht.'], 401);
        }

        $errors = [];
        $password = $request->input('password');
        if (mb_strlen($password) < AuthService::MIN_PASSWORD_LENGTH) {
            $errors[] = 'Das Passwort braucht mindestens ' . AuthService::MIN_PASSWORD_LENGTH . ' Zeichen.';
        } elseif (mb_strlen($password) > 200) {
            $errors[] = 'Das Passwort ist zu lang.';
        } elseif ($password !== $request->input('confirm')) {
            $errors[] = 'Die beiden Passwörter stimmen nicht überein.';
        }
        $skipCodes = $request->input('codes_action') === 'skip';
        if (!$skipCodes && $request->input('codes_saved') !== '1') {
            $errors[] = 'Bitte bestätigen, dass die Codes gesichert sind.';
        }
        if ($errors !== []) {
            return $this->form($request, $errors);
        }

        $secret = $this->session->get(self::SECRET);
        if (!is_string($secret) || $this->totp->verify($secret, $request->input('code'), time()) === null) {
            $this->auth->noteFailure($gate[0], $gate[1]);

            return $this->form($request, ['Der Bestätigungscode stimmt nicht.'], 401);
        }

        $mtime = $this->reset->markerMtime();
        $codes = $skipCodes ? [] : $this->plaintext();
        $this->auth->noteSuccess($gate[0], $gate[1]);
        try {
            $this->auth->applyReset(password_hash($password, PASSWORD_DEFAULT), $this->crypto->encrypt($secret), $codes);
        } catch (\Throwable) {
            return $this->form($request, ['Der Zugang konnte nicht gespeichert werden. Es wurde nichts geändert.'], 409);
        }
        $kept = $mtime !== null && $this->reset->clear($mtime);
        $this->forget();
        if ($codes !== []) {
            $this->session->set('recovery_pending', $codes);
            $this->session->set('recovery_saved', 1);
        }
        $this->session->set('reset_kept_files', $kept ? 1 : 0);

        return Response::redirect('/einstellungen/sicherheit');
    }

    /** @param list<string> $errors */
    private function gate(array $errors, int $status = 200): Response
    {
        return $this->page('auth/reset_code', [
            'errors' => $errors,
        ], $status);
    }

    /** @param list<string> $errors */
    private function form(Request $request, array $errors, int $status = 200): Response
    {
        $secret = $this->session->get(self::SECRET);
        $qr = null;
        if (is_string($secret) && $secret !== '') {
            try {
                $qr = $this->qr->dataUri($this->totp->provisioningUri($secret, 'hub', 'Personal Hub'));
            } catch (\Throwable) {
                $errors[] = 'Der QR-Code konnte nicht erzeugt werden. Bitte den Schlüssel manuell eingeben.';
            }
        }

        return $this->page('auth/reset', [
            'errors' => $errors,
            'secret' => is_string($secret) ? $secret : '',
            'qr' => $qr,
            'codes' => $this->plaintext(),
        ], $status);
    }

    private function locked(): Response
    {
        return $this->page('auth/login', [
            'error' => 'Zu viele Versuche. Bitte in 15 Minuten erneut versuchen.',
            'username' => '',
            'resetOpen' => false,
        ], 429);
    }

    private function ready(): bool
    {
        $code = $this->session->get(self::CODE);

        return is_string($code) && $code !== '' && $this->reset->matches($code) && $this->plaintext() !== [];
    }

    /** @return list<string> */
    private function plaintext(): array
    {
        $codes = $this->session->get(self::CODES);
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

    private function forget(): void
    {
        $this->session->remove(self::CODE);
        $this->session->remove(self::SECRET);
        $this->session->remove(self::CODES);
    }

    /** @param list<string> $codes */
    private function downloadResponse(array $codes): Response
    {
        $body = "Wiederherstellungscodes Personal Hub\nJeder Code gilt einmal.\n\n" . implode("\n", $codes) . "\n";

        return new Response(200, $body, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="wiederherstellungscodes.txt"',
        ]);
    }

    /** @param array<string, mixed> $data */
    private function page(string $template, array $data, int $status = 200): Response
    {
        $data += [
            'title' => 'Zugang zurücksetzen',
            'csrf' => $this->csrf->token(),
            'bodyClass' => 'auth',
            'error' => null,
            'notice' => null,
            'username' => '',
        ];

        return Response::html($this->view->render($template, $data), $status);
    }
}
