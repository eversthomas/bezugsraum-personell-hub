<?php

declare(strict_types=1);

namespace App\Install;

use App\Auth\AuthService;
use App\Auth\RecoveryCode;
use App\Auth\TotpVerifier;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

/**
 * Einrichtung bis zum Abschluss. Die Konfiguration entsteht erst nach einem gültigen TOTP-Code.
 * Der Benutzer wird erst angelegt, wenn der Code stimmt.
 */
final class InstallController
{
    private const SECRET = 'install_totp_secret';
    private const CODES = 'install_recovery_codes';

    public function __construct(
        private readonly SystemCheck $check,
        private readonly Session $session,
        private readonly Csrf $csrf,
        private readonly View $view,
        private readonly InstallDraft $draft,
        private readonly DatabaseProbe $probe,
        private readonly InstallFinisher $finisher,
        private readonly TotpVerifier $totp,
        private readonly TotpQr $qr,
        private readonly string $root = '',
        private readonly DocumentRoot $documentRoot = new DocumentRoot(),
        private readonly InstallTransport $transport = new InstallTransport(),
    ) {
    }

    public function handle(Request $request): Response
    {
        if (!$this->documentRoot->matches($this->root, $this->documentRootPath($request))) {
            return $this->render('install/docroot', ['title' => 'Einrichten']);
        }
        $path = rtrim($request->path, '/') ?: '/';
        if ($request->method === 'POST' && $path === '/einrichten/datenbank/testen') {
            return $this->testDatabase($request);
        }
        if ($request->method === 'POST' && $path === '/einrichten/datenbank') {
            return $this->saveDatabase($request);
        }
        if ($request->method === 'GET' && $path === '/einrichten/datenbank') {
            return $this->showDatabase($request);
        }
        if ($request->method === 'POST' && $path === '/einrichten/konto') {
            return $this->finish($request);
        }
        if ($request->method === 'GET' && $path === '/einrichten/konto') {
            return $this->showAccount($request);
        }
        if ($request->method === 'GET' && $path === '/einrichten/codes.txt') {
            return $this->downloadCodes();
        }
        if ($request->method === 'GET' && ($path === '/' || $path === '/einrichten')) {
            return $this->checkPage($request);
        }

        return Response::notFound();
    }

    private function checkPage(Request $request): Response
    {
        $lines = $this->check->assess($request);

        return $this->render('install/check', [
            'title' => 'Einrichten',
            'lines' => $lines,
            'ready' => !$this->hasRed($lines),
        ]);
    }

    private function showDatabase(Request $request): Response
    {
        if ($this->check->blocks($request)) {
            return $this->checkPage($request);
        }
        if ($this->draft->saved()) {
            return Response::redirect('/einrichten/konto');
        }

        return $this->databaseForm($request, [], null);
    }

    private function showAccount(Request $request): Response
    {
        if ($this->check->blocks($request)) {
            return $this->checkPage($request);
        }
        if (!$this->draft->saved()) {
            return Response::redirect('/einrichten/datenbank');
        }

        return $this->accountForm($request, []);
    }

    private function documentRootPath(Request $request): string
    {
        $value = $request->server['DOCUMENT_ROOT'] ?? '';

        return is_string($value) ? $value : '';
    }

    /** @param list<string> $errors */
    private function databaseForm(Request $request, array $errors, ?string $notice, bool $keepPosted = false): Response
    {
        $stored = $this->draft->get();
        $source = $keepPosted ? $request : null;

        return $this->render('install/database', [
            'title' => 'Einrichten',
            'csrf' => $this->csrf->token(),
            'host' => $this->field($source, 'host', $stored['host'] ?? '127.0.0.1'),
            'port' => $this->field($source, 'port', (string) ($stored['port'] ?? 3306)),
            'name' => $this->field($source, 'name', $stored['name'] ?? ''),
            'user' => $this->field($source, 'user', $stored['user'] ?? ''),
            'url' => $this->field($source, 'url', $stored['url'] ?? $this->suggestedUrl($request)),
            'timezone' => $this->field($source, 'timezone', $stored['timezone'] ?? 'Europe/Berlin'),
            'errors' => $errors,
            'notice' => $notice,
        ]);
    }

    private function testDatabase(Request $request): Response
    {
        $blocked = $this->guardDatabase($request);
        if ($blocked !== null) {
            return $blocked;
        }
        $read = $this->readDatabase($request);
        if ($read['errors'] !== []) {
            return $this->databaseForm($request, $read['errors'], null, true);
        }
        $values = $read['values'];
        if (!$this->probe->succeeds($values['host'], $values['port'], $values['name'], $values['user'], $values['password'])) {
            return $this->databaseForm($request, ['Die Verbindung ist fehlgeschlagen. Bitte den Zugang prüfen.'], null, true);
        }
        $this->draft->rememberProbe($values['host'], $values['port'], $values['name'], $values['user'], $values['password']);

        return $this->databaseForm($request, [], 'Die Verbindung steht. Der Zugang ist noch nicht gemerkt.', true);
    }

    private function saveDatabase(Request $request): Response
    {
        $blocked = $this->guardDatabase($request);
        if ($blocked !== null) {
            return $blocked;
        }
        $read = $this->readDatabase($request);
        if ($read['errors'] !== []) {
            return $this->databaseForm($request, $read['errors'], null, true);
        }
        $values = $read['values'];
        if (!$this->draft->probeMatches($values['host'], $values['port'], $values['name'], $values['user'], $values['password'])) {
            return $this->databaseForm($request, ['Bitte die Verbindung zuerst prüfen.'], null, true);
        }
        $this->draft->save($values);

        return Response::redirect('/einrichten/konto');
    }

    /** @param list<string> $errors */
    private function accountForm(Request $request, array $errors, int $status = 200): Response
    {
        $secret = $this->secret();
        $username = trim($request->input('username'));
        $qr = null;
        try {
            $qr = $this->qr->dataUri($this->totp->provisioningUri($secret, 'hub', 'Personal Hub'));
        } catch (\Throwable) {
            $errors[] = 'Der QR-Code konnte nicht erzeugt werden. Bitte den Schlüssel manuell eingeben.';
        }

        return $this->render('install/user', [
            'title' => 'Einrichten',
            'csrf' => $this->csrf->token(),
            'errors' => $errors,
            'username' => $username,
            'minLength' => AuthService::MIN_PASSWORD_LENGTH,
            'secret' => $secret,
            'qr' => $qr,
            'recoveryCodes' => $this->recoveryCodes(),
        ], $status);
    }

    private function finish(Request $request): Response
    {
        $blocked = $this->guardAccount($request);
        if ($blocked !== null) {
            return $blocked;
        }
        $database = $this->draft->get();
        if ($database === null) {
            return Response::redirect('/einrichten/datenbank');
        }
        $username = trim($request->input('username'));
        $password = $request->input('password');
        $errors = $this->accountErrors($username, $password);
        $skipCodes = $request->input('codes_action') === 'skip';
        if (!$skipCodes && $request->input('codes_saved') !== '1') {
            $errors[] = 'Bitte bestätigen, dass die Codes gesichert sind.';
        }
        if ($errors !== []) {
            return $this->accountForm($request, $errors);
        }
        $secret = $this->secret();
        if ($this->totp->verify($secret, $request->input('code'), time()) === null) {
            return $this->accountForm($request, ['Der Code stimmt nicht.'], 401);
        }
        $codes = $skipCodes ? [] : $this->recoveryCodes();
        try {
            $this->finisher->finish($database, $username, password_hash($password, PASSWORD_DEFAULT), $secret, $codes);
        } catch (InstallException) {
            return $this->accountForm($request, ['Die Einrichtung konnte nicht abgeschlossen werden. Es wurde keine Konfiguration geschrieben.']);
        }
        $secure = $this->session->secure();
        $this->session->remove(self::CODES);
        $this->session->remove(self::SECRET);
        $this->session->clear();

        return Response::redirect('/login?eingerichtet=1')->withCookie(Session::NAME, '', [
            'expires' => 1,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** @return list<string> */
    private function accountErrors(string $username, string $password): array
    {
        $errors = [];
        if (preg_match('/^[A-Za-z0-9._-]{1,64}$/', $username) !== 1) {
            $errors[] = 'Der Benutzername darf Buchstaben, Ziffern, Punkt, Unterstrich und Bindestrich enthalten.';
        }
        if (mb_strlen($password) < AuthService::MIN_PASSWORD_LENGTH) {
            $errors[] = 'Das Passwort braucht mindestens ' . AuthService::MIN_PASSWORD_LENGTH . ' Zeichen.';
        } elseif (mb_strlen($password) > 200) {
            $errors[] = 'Das Passwort ist zu lang.';
        }

        return $errors;
    }

    private function secret(): string
    {
        $current = $this->session->get(self::SECRET);
        if (is_string($current) && $current !== '') {
            return $current;
        }
        $secret = $this->totp->generateSecret();
        $this->session->set(self::SECRET, $secret);

        return $secret;
    }

    /** @return list<string> */
    private function recoveryCodes(): array
    {
        $current = $this->session->get(self::CODES);
        if (is_array($current) && count($current) === RecoveryCode::SET_SIZE) {
            return array_values(array_map('strval', $current));
        }
        $codes = RecoveryCode::generateSet();
        $this->session->set(self::CODES, $codes);

        return $codes;
    }

    private function downloadCodes(): Response
    {
        $codes = $this->session->get(self::CODES);
        if (!is_array($codes) || $codes === []) {
            return Response::notFound();
        }
        $body = "Wiederherstellungscodes Personal Hub\nJeder Code gilt einmal.\n\n" . implode("\n", array_map('strval', $codes)) . "\n";

        return new Response(200, $body, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="wiederherstellungscodes.txt"',
        ]);
    }

    private function guardAccount(Request $request): ?Response
    {
        if ($this->check->blocks($request)) {
            return $this->checkPage($request);
        }
        if (!$this->csrf->isValid($request)) {
            return new Response(403, "Ungültige Anfrage\n", ['Content-Type' => 'text/plain; charset=utf-8']);
        }
        if (!$this->draft->saved()) {
            return Response::notFound();
        }

        return null;
    }

    private function guardDatabase(Request $request): ?Response
    {
        if ($this->check->blocks($request)) {
            return $this->checkPage($request);
        }
        if (!$this->csrf->isValid($request)) {
            return new Response(403, "Ungültige Anfrage\n", ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        return null;
    }

    /**
     * @return array{errors: list<string>, values: array{host: string, port: int, name: string, user: string, password: string, url: string, timezone: string}}
     */
    private function readDatabase(Request $request): array
    {
        $host = trim($request->input('host'));
        $portText = trim($request->input('port'));
        $name = trim($request->input('name'));
        $user = trim($request->input('user'));
        $password = $request->input('password');
        $url = trim($request->input('url'));
        $timezone = trim($request->input('timezone'));
        $errors = [];
        $policy = new DatabaseHost(DatabaseHost::allowsRemote($this->root));
        $accepted = $policy->accept($host, $portText);
        if ($accepted === null) {
            $errors[] = $policy->explain($host, $portText);
        }
        if ($name === '' || strlen($name) > 64) {
            $errors[] = 'Bitte einen Datenbanknamen angeben.';
        }
        if ($user === '' || strlen($user) > 64) {
            $errors[] = 'Bitte einen Datenbankbenutzer angeben.';
        }
        if (strlen($password) > 200) {
            $errors[] = 'Das Datenbankpasswort ist zu lang.';
        }
        $parts = parse_url($url);
        if (
            !is_array($parts)
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || ($parts['host'] ?? '') === ''
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            $errors[] = 'Die App-Adresse muss mit http:// oder https:// beginnen.';
        } elseif (!InstallTransport::allowsHttpUrl($url)) {
            $errors[] = 'Eine http-Adresse ist nur für localhost zulässig.';
        }
        if (!in_array($timezone, timezone_identifiers_list(), true)) {
            $errors[] = 'Die Zeitzone ist unbekannt.';
        }

        return ['errors' => $errors, 'values' => [
            'host' => $accepted['host'] ?? $host,
            'port' => $accepted['port'] ?? 0,
            'name' => $name,
            'user' => $user,
            'password' => $password,
            'url' => $url,
            'timezone' => $timezone,
        ]];
    }

    private function field(?Request $request, string $name, string $fallback): string
    {
        if ($request === null) {
            return $fallback;
        }
        $value = $request->input($name);

        return $value !== '' ? $value : $fallback;
    }

    private function suggestedUrl(Request $request): string
    {
        $host = $request->server['HTTP_HOST'] ?? '';
        if (!is_string($host) || preg_match('/^[A-Za-z0-9.-]+(?::\d{1,5})?$/', $host) !== 1) {
            if (!is_string($host) || preg_match('/^\[[0-9A-Fa-f:]+\](?::\d{1,5})?$/', $host) !== 1) {
                return '';
            }
        }

        return ($this->transport->isSecure($request) ? 'https://' : 'http://') . $host;
    }

    /** @param list<CheckLine> $lines */
    private function hasRed(array $lines): bool
    {
        foreach ($lines as $line) {
            if ($line->level === CheckLine::RED) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $data */
    private function render(string $template, array $data, int $status = 200): Response
    {
        $data += [
            'bodyClass' => 'auth',
        ];

        return Response::html($this->view->render($template, $data), $status);
    }
}
