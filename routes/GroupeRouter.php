<?php

namespace Koyok\democratia\routes;

use Koyok\democratia\domain\controllers\GroupeController;
use Koyok\democratia\middleware\RoleGroupeMiddleware;
use League\Route\RouteGroup;

final class GroupeRouter implements RouterInterface
{
    public static function Register(): void
    {
        [$router, $_] = Router::GetInstace();
        Router::SetContainer(GroupeController::class);
        $router->group('/groupes', function (RouteGroup $route) {
            $route->post('/theme', [GroupeController::class, 'AjouterTheme']);
            $route->post('/internaute', [GroupeController::class, 'AjouterInternaute'])->middleware(new RoleGroupeMiddleware(2));
            $route->get('/{idInternaute:uuid}', [GroupeController::class, 'GetGroupe']);
            $route->get('/obtenirImageGroupes/{idInternaute:uuid}', [GroupeController::class, 'GetImageDeGroupe']);
            $route->get('/{idGroupe:uuid}/thematiqueJoin', [GroupeController::class, 'GetThematiquesDUnGroupe']);
            $route->post('/{idInternaute:uuid}', [GroupeController::class, 'AjouterGroupe']);
            $route->get('/publierImage/{idGroupe}', [GroupeController::class, 'PublierImageGroupe']);
        });
    }
}
