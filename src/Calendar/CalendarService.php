<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Core\Crypto;
use App\Core\Logger;
use App\Core\Time;

/**
 * Verwaltung und Abruf der Kalenderquellen. Die URL liegt nur verschlüsselt in der Datenbank
 * und taucht weder in Antworten noch in Logs auf.
 */
final class CalendarService
{
    public const PAST_DAYS = 30;
    public const FUTURE_DAYS = 90;
    public const OVERVIEW_DAYS = 7;
    public const OVERVIEW_LIMIT = 8;
    public const MIN_INTERVAL = 5;
    public const MAX_INTERVAL = 1440;

    /** @var \Closure(): int */
    private \Closure $clock;

    public function __construct(
        private readonly SourceRepository $sources,
        private readonly EventRepository $events,
        private readonly IcsFetcher $fetcher,
        private readonly UrlGuard $guard,
        private readonly IcsParser $parser,
        private readonly Crypto $crypto,
        private readonly Logger $logger,
        ?\Closure $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    /**
     * Legt eine Quelle an (ohne Abruf). Die Adresse wird formal geprüft, aber nicht aufgerufen.
     *
     * @throws \InvalidArgumentException bei ungültigen Eingaben
     */
    public function addSource(string $name, string $context, string $color, string $url, int $intervalMin = 15): int
    {
        [$name, $color, $intervalMin] = $this->validate($name, $context, $color, $intervalMin);
        $hint = $this->hint($url);

        return $this->sources->create(
            $name,
            $context,
            $color,
            $this->crypto->encrypt(UrlGuard::normalize($url)),
            $hint,
            $intervalMin,
            $this->time(),
        );
    }

    /**
     * @throws \InvalidArgumentException bei ungültigen Eingaben
     */
    public function updateSource(int $id, string $name, string $context, string $color, int $intervalMin): void
    {
        $this->require($id);
        [$name, $color, $intervalMin] = $this->validate($name, $context, $color, $intervalMin);
        $this->sources->updateDetails($id, $name, $context, $color, $intervalMin);
    }

    /** Prüft eine Adresse durch einen echten Abruf, ohne etwas zu speichern. */
    public function test(string $url): TestResult
    {
        try {
            $this->guard->check($url);
            $result = $this->fetcher->fetch($url);
            $now = new \DateTimeImmutable('@' . $this->now());
            $events = $this->parser->parse(
                $result->body,
                $now->modify('-' . self::PAST_DAYS . ' days'),
                $now->modify('+' . self::FUTURE_DAYS . ' days'),
            );

            return new TestResult(true, count($events), null);
        } catch (FetchException $e) {
            return new TestResult(false, 0, $e->getMessage());
        }
    }

    public const REMINDER_CHOICES = [5, 10, 15, 30, 60];

    /** Hinweis vor Terminen dieser Quelle (null = aus). @throws \InvalidArgumentException */
    public function setReminder(int $id, ?int $minutes): void
    {
        $this->require($id);
        if ($minutes !== null && !in_array($minutes, self::REMINDER_CHOICES, true)) {
            throw new \InvalidArgumentException('Ungültiger Vorlauf.');
        }
        $this->sources->setReminder($id, $minutes);
    }

    /**
     * Beansprucht fällige Terminhinweise (jeder Termin genau einmal).
     *
     * @return list<array{source_id: int, uid_hash: string, starts_at: string, title: string, location: string, source: string, minutes: int}>
     */
    public function claimDueEventReminders(): array
    {
        $this->events->purgeReminderLog((new \DateTimeImmutable('@' . $this->now()))->modify('-2 days'));

        return $this->events->claimReminders(new \DateTimeImmutable('@' . $this->now()));
    }

    public function releaseEventReminder(int $sourceId, string $uidHash, string $startsAt): void
    {
        $this->events->releaseReminder($sourceId, $uidHash, $startsAt);
    }

    public function replaceUrl(int $id, string $url): void
    {
        $this->require($id);
        $hint = $this->hint($url);
        $this->sources->replaceUrl($id, $this->crypto->encrypt(UrlGuard::normalize($url)), $hint);
    }

    public function pause(int $id): void
    {
        $this->require($id);
        $this->sources->setActive($id, false);
    }

    public function resume(int $id): void
    {
        $this->require($id);
        $this->sources->setActive($id, true);
    }

    public function remove(int $id): void
    {
        $this->require($id);
        $this->sources->delete($id);
    }

    /** @return list<Source> */
    public function sources(): array
    {
        return $this->sources->all();
    }

    /**
     * Ruft eine Quelle ab und ersetzt ihre Termine. Bei Fehlern bleibt der alte Stand erhalten
     * und der Fehler wird an der Quelle vermerkt.
     */
    public function refresh(int $id): bool
    {
        $source = $this->require($id);
        $now = $this->time();
        try {
            $url = $this->crypto->decrypt($source->urlEncrypted);
            $result = $this->fetcher->fetch($url, $source->etag);
            if ($result->notModified) {
                $this->sources->markSuccess($id, $source->etag, $now);

                return true;
            }
            $anchor = new \DateTimeImmutable('@' . $this->now());
            $events = $this->parser->parse(
                $result->body,
                $anchor->modify('-' . self::PAST_DAYS . ' days'),
                $anchor->modify('+' . self::FUTURE_DAYS . ' days'),
            );
            $this->events->replaceForSource($id, $events, $now);
            $this->sources->markSuccess($id, $result->etag, $now);

            return true;
        } catch (FetchException $e) {
            $this->sources->markFailure($id, $e->getMessage(), $now);
            $this->logger->log('warning', 'calendar.refresh_failed', ['source' => $id]);

            return false;
        } catch (\Throwable $e) {
            $this->sources->markFailure($id, 'Unerwarteter Fehler beim Abruf.', $now);
            $this->logger->error('calendar.refresh_error', $e);

            return false;
        }
    }

    /**
     * Heute und die Termine der folgenden Tage für den Leitstand. Enthält keine Adressen.
     *
     * @return array{today: list<array{title: string, location: string, allDay: bool, when: string, day: string, time: string, source: string, class: string}>, upcoming: list<array{title: string, location: string, allDay: bool, when: string, day: string, time: string, source: string, class: string}>}
     */
    public function dashboard(\DateTimeImmutable $now): array
    {
        $utc = new \DateTimeZone('UTC');
        $local = $now->setTimezone(new \DateTimeZone(Time::DISPLAY_ZONE));
        $dayStart = $local->setTime(0, 0);
        $dayEnd = $dayStart->modify('+1 day');
        $horizon = $dayStart->modify('+' . (self::OVERVIEW_DAYS + 1) . ' days');
        $todayKey = $dayStart->format('Y-m-d');
        $horizonKey = $horizon->format('Y-m-d');

        $sources = [];
        foreach ($this->sources->all() as $source) {
            $sources[$source->id] = $source;
        }

        $today = [];
        $upcoming = [];
        foreach ($this->events->between($dayStart->setTimezone($utc), $horizon->setTimezone($utc)) as $row) {
            $source = $sources[$row['source_id']] ?? null;
            if ($source === null) {
                continue;
            }
            if ($row['all_day']) {
                $startKey = substr($row['starts_at'], 0, 10);
                $endKey = substr($row['ends_at'], 0, 10);
                if ($startKey <= $todayKey && $endKey > $todayKey) {
                    $today[] = $this->entry($row, $source, false);
                } elseif ($startKey > $todayKey && $startKey < $horizonKey) {
                    $upcoming[] = $this->entry($row, $source, true);
                }
                continue;
            }
            $startAt = new \DateTimeImmutable($row['starts_at'], $utc);
            $endAt = new \DateTimeImmutable($row['ends_at'], $utc);
            if ($endAt > $dayStart && $startAt < $dayEnd) {
                $today[] = $this->entry($row, $source, false);
            } elseif ($startAt >= $dayEnd && $startAt < $horizon) {
                $upcoming[] = $this->entry($row, $source, true);
            }
        }

        $byStart = static function (array $a, array $b): int {
            if ($a['all_day'] !== $b['all_day']) {
                return $a['all_day'] ? -1 : 1;
            }

            return strcmp((string) $a['starts_at'], (string) $b['starts_at']);
        };
        usort($today, $byStart);
        usort($upcoming, $byStart);

        return [
            'today' => array_map($this->present(...), $today),
            'upcoming' => array_map($this->present(...), array_slice($upcoming, 0, self::OVERVIEW_LIMIT)),
        ];
    }

    /** Wird vom Cronjob aufgerufen: ruft alle fälligen Quellen ab und räumt alte Termine auf. */
    public function refreshDue(): int
    {
        $count = 0;
        foreach ($this->sources->due($this->time()) as $source) {
            $this->refresh($source->id);
            ++$count;
        }
        $this->events->purgeEndedBefore((new \DateTimeImmutable('@' . $this->now()))->modify('-' . self::PAST_DAYS . ' days'));

        return $count;
    }

    private function require(int $id): Source
    {
        return $this->sources->find($id) ?? throw new \InvalidArgumentException('Quelle nicht gefunden.');
    }

    /** @return array{string, string, int} */
    private function validate(string $name, string $context, string $color, int $intervalMin): array
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('Bitte einen Namen (höchstens 120 Zeichen) angeben.');
        }
        if (!$this->sources->contextExists($context)) {
            throw new \InvalidArgumentException('Unbekannter Kontext.');
        }
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color) !== 1) {
            throw new \InvalidArgumentException('Farbe muss wie #2563EB angegeben werden.');
        }

        return [$name, strtoupper($color), max(self::MIN_INTERVAL, min(self::MAX_INTERVAL, $intervalMin))];
    }

    /** Anzeigetext ohne geheimen Teil: nur der Servername. */
    private function hint(string $url): string
    {
        $parts = parse_url(UrlGuard::normalize($url));
        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || !isset($parts['host']) || $parts['host'] === '') {
            throw new \InvalidArgumentException('Bitte eine https-Adresse (oder webcal://) eingeben.');
        }

        return mb_substr(strtolower($parts['host']), 0, 150) . '/…';
    }

    /** @var list<string> */
    private const WEEKDAYS = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];

    /** @var array<int, string> */
    private const MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    /**
     * @param array{source_id: int, starts_at: string, ends_at: string, all_day: bool, title: string, location: string} $row
     * @return array{title: string, location: string, allDay: bool, when: string, day: string, time: string, source: string, class: string, all_day: bool, starts_at: string}
     */
    private function entry(array $row, Source $source, bool $withDay): array
    {
        $zone = new \DateTimeZone(Time::DISPLAY_ZONE);
        if ($row['all_day']) {
            $start = new \DateTimeImmutable(substr($row['starts_at'], 0, 10) . ' 00:00:00', $zone);
            $time = 'ganztägig';
        } else {
            $start = (new \DateTimeImmutable($row['starts_at'], new \DateTimeZone('UTC')))->setTimezone($zone);
            $end = (new \DateTimeImmutable($row['ends_at'], new \DateTimeZone('UTC')))->setTimezone($zone);
            $time = $start->format('H:i') === $end->format('H:i')
                ? $start->format('H:i')
                : $start->format('H:i') . '–' . $end->format('H:i');
        }
        $day = self::WEEKDAYS[(int) $start->format('w')] . ', ' . $start->format('j. ') . self::MONTHS[(int) $start->format('n')];
        $when = $withDay ? $day . ', ' . $time : $time;

        return [
            'title' => $row['title'],
            'location' => $row['location'],
            'allDay' => $row['all_day'],
            'when' => $when,
            'day' => $withDay ? $day : '',
            'time' => $time,
            'source' => $source->name,
            'class' => Palette::classFor($source->color),
            'all_day' => $row['all_day'],
            'starts_at' => $row['starts_at'],
        ];
    }

    /**
     * @param array{title: string, location: string, allDay: bool, when: string, day: string, time: string, source: string, class: string, all_day: bool, starts_at: string} $entry
     * @return array{title: string, location: string, allDay: bool, when: string, day: string, time: string, source: string, class: string}
     */
    private function present(array $entry): array
    {
        return [
            'title' => $entry['title'],
            'location' => $entry['location'],
            'allDay' => $entry['allDay'],
            'when' => $entry['when'],
            'day' => $entry['day'],
            'time' => $entry['time'],
            'source' => $entry['source'],
            'class' => $entry['class'],
        ];
    }

    private function now(): int
    {
        return ($this->clock)();
    }

    private function time(): string
    {
        return gmdate('Y-m-d H:i:s', $this->now());
    }
}
