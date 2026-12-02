<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\IconSprite;
use PHPUnit\Framework\TestCase;

final class IconSpriteTest extends TestCase
{
    public function testBuildsSymbolFromPath(): void
    {
        $dir = $this->directory();
        file_put_contents($dir . '/house.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M1 2"/></svg>');

        $markup = IconSprite::markup($dir);

        self::assertStringContainsString('id="icon-house"', $markup);
        self::assertStringContainsString('d="M1 2"', $markup);
        self::assertStringContainsString('stroke-width="1.75"', $markup);
        self::assertStringNotContainsString('<script', $markup);
    }

    public function testRejectsScript(): void
    {
        $dir = $this->directory();
        file_put_contents($dir . '/x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->expectException(\RuntimeException::class);
        IconSprite::markup($dir);
    }

    public function testRejectsHref(): void
    {
        $dir = $this->directory();
        file_put_contents($dir . '/x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><path d="M0 0" href="https://example.test"/></svg>');

        $this->expectException(\RuntimeException::class);
        IconSprite::markup($dir);
    }

    public function testRealIconsBuild(): void
    {
        $markup = IconSprite::markup();

        self::assertStringContainsString('id="icon-house"', $markup);
        self::assertStringContainsString('id="icon-trash-2"', $markup);
        self::assertStringNotContainsString('<script', $markup);
    }

    private function directory(): string
    {
        $dir = sys_get_temp_dir() . '/ph-icons-' . bin2hex(random_bytes(4));
        mkdir($dir, 0777, true);

        return $dir;
    }
}
