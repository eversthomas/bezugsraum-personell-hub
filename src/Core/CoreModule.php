<?php

declare(strict_types=1);

namespace App\Core;

use App\Auth\RecoveryCodeService;
use App\Calendar\CalendarService;
use App\Core\Contracts\ModuleInterface;
use App\Items\ItemService;
use App\Items\TaskService;
use App\Links\QuickLinkService;

/**
 * Grundgerüst der angemeldeten Oberfläche: Startseite und Kalenderseite.
 */
final class CoreModule implements ModuleInterface
{
    public function services(Container $container): void
    {
    }

    public function routes(Router $router, Container $container): void
    {
        $home = static fn (): HomeController => new HomeController(
            $container->get(View::class),
            $container->get(Csrf::class),
            $container->get(CalendarService::class),
            $container->get(ItemService::class),
            $container->get(TaskService::class),
            $container->get(QuickLinkService::class),
            $container->get(RecoveryCodeService::class),
        );
        $router->get('/', fn (Request $request, array $params) => $home()->show($request, $params), Router::AUTH_REDIRECT);
        $router->get('/api/v1/home', fn (Request $request, array $params) => $home()->summary($request, $params));
        $router->get('/kalender', function (Request $request) use ($container): Response {
            $html = $container->get(View::class)->render('calendar', [
                'title' => 'Kalender',
                'csrf' => $container->get(Csrf::class)->token(),
                'bodyClass' => 'app',
                'shell' => true,
                'active' => 'kalender',
            ]);

            return Response::html($html);
        });
        $router->get('/cron/{token}', function (Request $request, array $params) use ($container): Response {
            return $container->get(CronController::class)->run($request, $params);
        }, Router::AUTH_NONE);
        $router->get('/aktualisieren', function (Request $request, array $params) use ($container): Response {
            return $container->get(UpdateController::class)->show($request, $params);
        });
        $router->post('/aktualisieren', function (Request $request, array $params) use ($container): Response {
            return $container->get(UpdateController::class)->apply($request, $params);
        });
        $contexts = static fn (): ContextController => new ContextController(
            new ContextService($container->get(ContextRepository::class)),
            $container->get(View::class),
            $container->get(Csrf::class),
            $container->get(Session::class),
        );
        $router->get('/einstellungen/kontexte', fn (Request $request, array $params) => $contexts()->index($request, $params));
        $router->post('/einstellungen/kontexte', fn (Request $request, array $params) => $contexts()->create($request, $params));
        $router->post('/einstellungen/kontexte/{key}/hoch', fn (Request $request, array $params) => $contexts()->up($request, $params));
        $router->post('/einstellungen/kontexte/{key}/runter', fn (Request $request, array $params) => $contexts()->down($request, $params));
        $router->post('/einstellungen/kontexte/{key}/entfernen', fn (Request $request, array $params) => $contexts()->delete($request, $params));
        $router->post('/einstellungen/kontexte/{key}', fn (Request $request, array $params) => $contexts()->update($request, $params));
    }

    public function cronJobs(): array
    {
        return [];
    }

    public function navItems(): array
    {
        return [];
    }
}
