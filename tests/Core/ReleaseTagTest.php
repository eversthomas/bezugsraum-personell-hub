<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\ReleaseTag;
use PHPUnit\Framework\TestCase;

final class ReleaseTagTest extends TestCase
{
    public function testStableTagIsANormalRelease(): void
    {
        $tag = ReleaseTag::parse('v0.2.0');

        self::assertFalse($tag->prerelease());
        self::assertSame('v0.2.0', $tag->releaseName());
        self::assertSame('v0.2.0', $tag->stable());
        self::assertSame('personal-hub-v0.2.0.zip', $tag->zipBasename());
        self::assertTrue($tag->replaces('v0.2.0'));
        $env = $tag->toEnv();
        self::assertStringContainsString("release=v0.2.0\n", $env);
        self::assertStringContainsString('prerelease=0', $env);
        self::assertStringContainsString('latest=1', $env);
    }

    public function testRcTagPublishesBesideTheStableRelease(): void
    {
        $tag = ReleaseTag::parse('v0.2.0-rc.1');

        self::assertTrue($tag->prerelease());
        self::assertSame('v0.2.0-rc.1', $tag->releaseName());
        self::assertSame('v0.2.0', $tag->stable());
        self::assertSame('personal-hub-v0.2.0-rc.1.zip', $tag->zipBasename());
        self::assertFalse($tag->replaces('v0.2.0'));
        self::assertTrue($tag->replaces('v0.2.0-rc.1'));
        self::assertNotSame(ReleaseTag::parse('v0.2.0')->zipBasename(), $tag->zipBasename());

        $env = $tag->toEnv();
        self::assertStringContainsString("release=v0.2.0-rc.1\n", $env);
        self::assertStringContainsString("stable=v0.2.0\n", $env);
        self::assertStringNotContainsString("release=v0.2.0\n", $env);
        self::assertStringContainsString('prerelease=1', $env);
        self::assertStringContainsString('latest=0', $env);
        self::assertStringContainsString('zip=build/personal-hub-v0.2.0-rc.1.zip', $env);
        self::assertStringContainsString('sha256=build/personal-hub-v0.2.0-rc.1.zip.sha256', $env);
    }

    public function testOtherTagShapesAreRejected(): void
    {
        foreach (['v1.2', 'v1.2.3-rc', 'v1.2.3-rc.0', 'v1.2.3-rc.01', 'v1.2.3-beta.1', 'v01.2.3', '1.2.3', 'v1.2.3-rc.1.2'] as $tag) {
            $rejected = false;
            try {
                ReleaseTag::parse($tag);
            } catch (\InvalidArgumentException) {
                $rejected = true;
            }
            self::assertTrue($rejected, $tag);
        }
    }
}
