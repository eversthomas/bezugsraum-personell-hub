<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\ReleaseBuilder;
use App\Core\ReleaseTag;
use PHPUnit\Framework\TestCase;

final class ReleaseBuilderTest extends TestCase
{
    private string $root;

    private string $output;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/ph-rel-src-' . bin2hex(random_bytes(4));
        $this->output = sys_get_temp_dir() . '/ph-rel-out-' . bin2hex(random_bytes(4));
        foreach ([
            'src',
            'docs',
            'tests',
            'config/keys',
            'storage/logs',
            'vendor',
            '.git',
            '.github/workflows',
        ] as $dir) {
            mkdir($this->root . '/' . $dir, 0755, true);
        }
        file_put_contents($this->root . '/README.md', 'liesmich');
        file_put_contents($this->root . '/CHANGELOG.md', 'änderungen');
        file_put_contents($this->root . '/docs/geheim.md', 'intern');
        file_put_contents($this->root . '/src/App.php', '<?php ');
        file_put_contents($this->root . '/tests/Nope.php', '<?php ');
        file_put_contents($this->root . '/config/config.php', 'geheim');
        file_put_contents($this->root . '/config/modules.php', '<?php return [];');
        file_put_contents($this->root . '/config/keys/app.key', 'key');
        file_put_contents($this->root . '/storage/secret.txt', 'nicht mitgeben');
        file_put_contents($this->root . '/storage/.htaccess', "Require all denied\n");
        file_put_contents($this->root . '/vendor/autoload.php', '<?php ');
        file_put_contents($this->root . '/.git/config', 'git');
        file_put_contents($this->root . '/.github/workflows/ci.yml', 'ci');
    }

    protected function tearDown(): void
    {
        $this->remove($this->root);
        $this->remove($this->output);
    }

    public function testRcBuildKeepsAnExistingStableZip(): void
    {
        $builder = new ReleaseBuilder($this->root);
        $stable = $builder->build(ReleaseTag::parse('v0.2.0'), $this->output);
        $rc = $builder->build(ReleaseTag::parse('v0.2.0-rc.1'), $this->output);

        self::assertFileExists($stable['zip']);
        self::assertFileExists($stable['sha256']);
        self::assertFileExists($rc['zip']);
        self::assertNotSame($stable['zip'], $rc['zip']);
        self::assertSame(
            hash_file('sha256', $rc['zip']) . '  personal-hub-v0.2.0-rc.1.zip' . "\n",
            (string) file_get_contents($rc['sha256']),
        );

        $names = $this->entries($rc['zip']);
        self::assertContains('personal-hub/src/App.php', $names);
        self::assertContains('personal-hub/config/modules.php', $names);
        self::assertContains('personal-hub/vendor/autoload.php', $names);
        self::assertContains('personal-hub/storage/.htaccess', $names);
        self::assertContains('personal-hub/storage/logs/.gitkeep', $names);
        self::assertContains('personal-hub/config/keys/.gitkeep', $names);
        self::assertNotContains('personal-hub/README.md', $names);
        self::assertNotContains('personal-hub/CHANGELOG.md', $names);
        self::assertNotContains('personal-hub/docs/geheim.md', $names);
        self::assertNotContains('personal-hub/tests/Nope.php', $names);
        self::assertNotContains('personal-hub/config/config.php', $names);
        self::assertNotContains('personal-hub/config/keys/app.key', $names);
        self::assertNotContains('personal-hub/storage/secret.txt', $names);
        self::assertNotContains('personal-hub/.git/config', $names);
        self::assertNotContains('personal-hub/.github/workflows/ci.yml', $names);
        $htaccess = (string) file_get_contents('zip://' . $rc['zip'] . '#personal-hub/vendor/.htaccess');
        self::assertStringContainsString('Require all denied', $htaccess);
    }

    /** @return list<string> */
    private function entries(string $zipPath): array
    {
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($zipPath));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name !== false) {
                $names[] = $name;
            }
        }
        $zip->close();

        return $names;
    }

    private function remove(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $names = scandir($dir);
        if ($names === false) {
            return;
        }
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $path = $dir . '/' . $name;
            if (is_dir($path)) {
                $this->remove($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
