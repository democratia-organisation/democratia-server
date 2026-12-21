<?php

namespace Koyok\democratia\routes;

use Koyok\democratia\domain\controllers\InternauteController;
use Koyok\democratia\middleware\NoCacheMiddleware;
use League\Route\RouteGroup;

final class InternauteRouter implements RouterInterface
{
    public static function Register(): void
    {
        [$router, $_] = Router::GetInstace();
        Router::SetContainer(InternauteController::class);
        $router->group('/users', function (RouteGroup $route) {
            $route->get('/groupes/{idInternaute:uuid}', [InternauteController::class, 'GetGroupe']);
            $route->patch('', [InternauteController::class, 'ModifierInternaute']);
            $route->post('', [InternauteController::class, 'CreerInternaute']);
            $route->delete('/{idInternaute:uuid}', [InternauteController::class, 'SupprimerInternaute']);
            $route->get('/{email}/doublon', [InternauteController::class, 'GetMailDoublon']);
            $route->get('/{idInternaute:uuid}', [InternauteController::class, 'GetInternaute']);

        });
        $router->group('/auth', function (RouteGroup $route) {
            $route->post('/login', [InternauteController::class, 'Login'])->middleware(new NoCacheMiddleware);
            $route->post('/refresh', [InternauteController::class, 'Refresh'])->middleware(new NoCacheMiddleware);
            $route->post('/logout', [InternauteController::class, 'Logout']);
        });
    }
}
