<?php

declare(strict_types=1);

namespace App\Core;

use App\Auth\RecoveryCodeService;
use App\Calendar\CalendarService;
use App\Items\Item;
use App\Items\ItemService;
use App\Items\TaskService;
use App\Links\QuickLinkService;

/**
 * Leitstand: Überblick aus Kalender, Inbox, Aufgaben und Schnellzugriff.
 */
final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly Csrf $csrf,
        private readonly CalendarService $calendar,
        private readonly ItemService $items,
        private readonly TaskService $tasks,
        private readonly QuickLinkService $links,
        private readonly RecoveryCodeService $recovery,
    ) {
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $html = $this->view->render('leitstand', [
            'title' => 'Leitstand',
            'csrf' => $this->csrf->token(),
            'bodyClass' => 'app',
            'shell' => true,
            'active' => 'leitstand',
            'home' => $this->payload(),
            'linkRows' => $this->links->all(),
            'linkColors' => $this->links->contextColors(),
            'recoveryHint' => $this->recovery->issued() && $this->recovery->remaining() < 3,
        ]);

        return Response::html($html);
    }

    /** @param array<string, string> $params */
    public function summary(Request $request, array $params = []): Response
    {
        return Response::json($this->payload());
    }

    /** @return array{today: list<array<string, mixed>>, upcoming: list<array<string, mixed>>, inbox: list<array{id: int, title: string, when: string}>, inboxCount: int, tasks: array{overdue: int, today: int, items: list<array{id: int, title: string, due: ?string, context: ?string, recurring: bool}>}} */
    private function payload(): array
    {
        $dash = $this->calendar->dashboard(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $inbox = [];
        foreach (array_slice($this->items->inbox(), 0, 8) as $item) {
            $inbox[] = $this->inboxItem($item);
        }
        $summary = $this->tasks->dueSummary();

        return [
            'today' => $dash['today'],
            'upcoming' => $dash['upcoming'],
            'inbox' => $inbox,
            'inboxCount' => $this->items->inboxCount(),
            'tasks' => [
                'overdue' => $summary['overdue'],
                'today' => $summary['today'],
                'items' => array_map(static fn (Item $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'due' => $item->dueDate,
                    'context' => $item->context,
                    'recurring' => $item->recurrence !== null,
                ], $summary['items']),
            ],
        ];
    }

    /** @return array{id: int, title: string, when: string} */
    private function inboxItem(Item $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'when' => Time::berlin($item->createdAt, 'd.m.Y H:i'),
        ];
    }
}
