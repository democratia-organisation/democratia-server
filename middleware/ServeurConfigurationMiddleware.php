<?php

namespace Koyok\democratia\middleware;

use Exception;
use Koyok\democratia\lib\{CodeDeRetourApi, ServiceConfigurationLibrary};
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};

final class ServeurConfigurationMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        while (ob_get_level()) {
            ob_end_clean();
        }
        $uri = $_SERVER['HTTP_HOST'];
        [$isInDeveloppment, $isInProduction] = ServiceConfigurationLibrary::EnvDetermination();
        if ($isInDeveloppment) {
            $uri = 'http://'.$uri;
            ini_set('display_errors', 0);
            error_reporting(E_ALL);
        } elseif ($isInProduction) {
            $uri = 'https://'.$uri;
            ServiceConfigurationLibrary::Https_Configuration();
            error_reporting(E_ERROR | E_PARSE);
        } else {
            throw new Exception('Paramètre de production invalide ou corrompu', CodeDeRetourApi::Malicious->value);
        }

        return $handler->handle($request);
    }
}
