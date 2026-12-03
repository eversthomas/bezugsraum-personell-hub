<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Tag für ein Release. vX.Y.Z ist stabil, vX.Y.Z-rc.N ist eine Vorabversion.
 * Der Upload-Name ist immer der ganze Tag, nie die stabile Fassung darunter.
 */
final class ReleaseTag
{
    private const PATTERN = '/^v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(?:-rc\.([1-9][0-9]*))?$/';

    private function __construct(
        private readonly string $tag,
        private readonly string $stable,
        private readonly bool $prerelease,
    ) {
    }

    public static function parse(string $tag): self
    {
        if (preg_match(self::PATTERN, $tag, $match) !== 1) {
            throw new \InvalidArgumentException('Der Tag muss vX.Y.Z oder vX.Y.Z-rc.N sein.');
        }
        $stable = 'v' . $match[1] . '.' . $match[2] . '.' . $match[3];
        $prerelease = isset($match[4]);
        if ($prerelease && $tag === $stable) {
            throw new \InvalidArgumentException('Ein Vorab-Tag darf das Release ' . $stable . ' nicht überschreiben.');
        }

        return new self($tag, $stable, $prerelease);
    }

    public function tag(): string
    {
        return $this->tag;
    }

    public function stable(): string
    {
        return $this->stable;
    }

    public function prerelease(): bool
    {
        return $this->prerelease;
    }

    /** Name des GitHub-Release. Bei einer Vorabversion der rc-Tag, nicht vX.Y.Z. */
    public function releaseName(): string
    {
        return $this->tag;
    }

    public function zipBasename(): string
    {
        return 'personal-hub-' . $this->tag . '.zip';
    }

    /**
     * true, wenn der Upload dieses Tags das genannte Release träfe.
     * Eine Vorabversion trifft das stabile Release nicht.
     */
    public function replaces(string $existingRelease): bool
    {
        return $existingRelease === $this->releaseName();
    }

    public function toEnv(): string
    {
        if ($this->prerelease && $this->releaseName() === $this->stable) {
            throw new \InvalidArgumentException('Ein Vorab-Tag darf das Release ' . $this->stable . ' nicht überschreiben.');
        }
        $zip = 'build/' . $this->zipBasename();

        return implode("\n", [
            'release=' . $this->releaseName(),
            'stable=' . $this->stable,
            'prerelease=' . ($this->prerelease ? '1' : '0'),
            'latest=' . ($this->prerelease ? '0' : '1'),
            'zip=' . $zip,
            'sha256=' . $zip . '.sha256',
        ]) . "\n";
    }
}
