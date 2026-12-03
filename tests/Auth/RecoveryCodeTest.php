<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Auth\AuthService;
use App\Auth\LoginAttemptRepository;
use App\Auth\LoginStatus;
use App\Auth\RecoveryCode;
use App\Auth\RecoveryCodeRepository;
use App\Auth\RecoveryCodeService;
use App\Auth\TotpVerifier;
use App\Auth\TrustedDeviceRepository;
use App\Auth\UserRepository;
use App\Core\Crypto;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use Tests\DbTestCase;

final class RecoveryCodeTest extends DbTestCase
{
    private Crypto $crypto;
    private RecoveryCodeService $codes;
    private AuthService $auth;
    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crypto = new Crypto(sodium_hex2bin(Crypto::generateKeyHex()));
        $this->codes = new RecoveryCodeService(new RecoveryCodeRepository($this->db), $this->crypto);
        $session = new Session(null, false);
        $this->secret = (new TotpVerifier())->generateSecret();
        (new UserRepository($this->db))->create(
            'demo',
            password_hash('correct-horse-battery', PASSWORD_DEFAULT),
            $this->crypto->encrypt($this->secret),
            gmdate('Y-m-d H:i:s'),
        );
        $this->auth = new AuthService(
            new UserRepository($this->db),
            new LoginAttemptRepository($this->db),
            new TrustedDeviceRepository($this->db),
            new TotpVerifier(),
            $this->crypto,
            $session,
            new Csrf($session),
            null,
            $this->codes,
        );
    }

    public function testACodeWorksOnce(): void
    {
        $code = RecoveryCode::generateSet()[0];
        $this->codes->replace([$code]);

        $request = new Request('POST', '/login/code', server: ['REMOTE_ADDR' => '203.0.113.8']);
        $this->auth->attemptPassword($request, 'demo', 'correct-horse-battery');
        $first = $this->auth->attemptTotp($request, $code, false);
        self::assertSame(LoginStatus::LoggedIn, $first->status);
        self::assertTrue($first->viaRecovery);
        self::assertSame(1, $this->auth->sessionOffer());

        $this->auth->logout();
        $this->auth->attemptPassword($request, 'demo', 'correct-horse-battery');
        $second = $this->auth->attemptTotp($request, $code, false);
        self::assertSame(LoginStatus::Invalid, $second->status);
        self::assertSame(0, $this->codes->remaining());
    }

    public function testReplacingCodesInvalidatesTheOldOnes(): void
    {
        $old = RecoveryCode::generate(RecoveryCode::LOGIN_GROUPS);
        $this->codes->replace([$old]);
        $fresh = RecoveryCode::generateSet();
        $this->codes->replace($fresh);

        self::assertFalse($this->codes->redeem($old));
        self::assertTrue($this->codes->redeem($fresh[0]));
        self::assertFalse($this->codes->redeem($fresh[0]));
    }
}
