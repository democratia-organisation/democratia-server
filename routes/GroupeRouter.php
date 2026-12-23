<?php

namespace Koyok\democratia\routes;

use Koyok\democratia\data\query\Api;
use Koyok\democratia\domain\controllers\GroupeController;
use Koyok\democratia\middleware\RoleGroupeMiddleware;
use League\Route\RouteGroup;

final class GroupeRouter implements RouterInterface
{
    public static function Register(): void
    {
        [$router, $_] = Router::GetInstace();
        $router->group('/groupes', function (RouteGroup $route) {
            $api = Router::$container->get(Api::class);
            Router::SetContainer(GroupeController::class);
            $route->post('/theme', [GroupeController::class, 'AjouterTheme']);
            $route->post('/internaute', [GroupeController::class, 'AjouterInternaute'])->middleware(new RoleGroupeMiddleware(2, $api));
            $route->get('/{idInternaute:uuid}', [GroupeController::class, 'GetGroupe']);
            $route->get('/obtenirImageGroupes/{idInternaute:uuid}', [GroupeController::class, 'GetImageDeGroupe']);
            $route->get('/{idGroupe:uuid}/thematiqueJoin', [GroupeController::class, 'GetThematiquesDUnGroupe']);
            $route->post('/{idInternaute:uuid}', [GroupeController::class, 'AjouterGroupe']);
            $route->get('/publierImage/{idGroupe}', [GroupeController::class, 'PublierImageGroupe']);
        });
    }
}
