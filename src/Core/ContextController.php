<?php

declare(strict_types=1);

namespace App\Core;

use App\Calendar\Palette;

final class ContextController
{
    private const BASE = '/einstellungen/kontexte';

    public function __construct(
        private readonly ContextService $contexts,
        private readonly View $view,
        private readonly Csrf $csrf,
        private readonly Session $session,
    ) {
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $flash = $this->session->get('flash');
        $this->session->remove('flash');

        return Response::html($this->view->render('settings/contexts', [
            'title' => 'Kontexte',
            'bodyClass' => 'app',
            'shell' => true,
            'active' => 'kontexte',
            'csrf' => $this->csrf->token(),
            'rows' => $this->contexts->all(),
            'palette' => Palette::COLORS,
            'flash' => is_array($flash) ? $flash : null,
        ]));
    }

    /** @param array<string, string> $params */
    public function create(Request $request, array $params = []): Response
    {
        try {
            $this->contexts->create($request->input('label'), $request->input('color', 'blue'));
        } catch (\InvalidArgumentException $e) {
            return $this->back('error', $e->getMessage());
        }

        return $this->back('ok', 'Kontext angelegt.');
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params): Response
    {
        try {
            $this->contexts->update($params['key'], $request->input('label'), $request->input('color', 'blue'));
        } catch (\InvalidArgumentException $e) {
            return $this->back('error', $e->getMessage());
        }

        return $this->back('ok', 'Kontext gespeichert.');
    }

    /** @param array<string, string> $params */
    public function up(Request $request, array $params): Response
    {
        return $this->move($params['key'], -1);
    }

    /** @param array<string, string> $params */
    public function down(Request $request, array $params): Response
    {
        return $this->move($params['key'], 1);
    }

    /** @param array<string, string> $params */
    public function delete(Request $request, array $params): Response
    {
        try {
            $this->contexts->delete($params['key']);
        } catch (\InvalidArgumentException $e) {
            return $this->back('error', $e->getMessage());
        }

        return $this->back('ok', 'Kontext gelöscht.');
    }

    private function move(string $key, int $direction): Response
    {
        try {
            $this->contexts->move($key, $direction);
        } catch (\InvalidArgumentException $e) {
            return $this->back('error', $e->getMessage());
        }

        return Response::redirect(self::BASE);
    }

    private function back(string $type, string $message): Response
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);

        return Response::redirect(self::BASE);
    }
}
