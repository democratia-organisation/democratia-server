<?php

namespace Koyok\democratia;

use Koyok\democratia\lib\ServiceConfigurationLibrary;
use Koyok\democratia\middleware\{CorsMiddleware, ErrorFormatMiddleware};
use Koyok\democratia\routes\Router;
use Laminas\Diactoros\Response\{EmptyResponse, JsonResponse};
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;

require_once './vendor/autoload.php';

[$router, $request] = Router::GetInstace();
Router::SetMiddleware();
Router::SetRoute();
Router::Register();

$emitter = new SapiEmitter;
try {
    // WASM envoie toujours un option qui ne doit pas être traité
    if ($request->getMethod() === 'OPTIONS') {
        $response = new EmptyResponse(204);
        $tabAllowed = ServiceConfigurationLibrary::EnvScanning('ALLOWED_HOST');
        $origin = $request->getHeaderLine('Origin');
        $response = CorsMiddleware::IsAllowed($request, explode(',', $tabAllowed), $origin) ? CorsMiddleware::withCorsHeaders($response, $tabAllowed) : $response;
    } else {
        $response = $router->dispatch($request);
    }
    $emitter->emit($response);
} catch (\Throwable $th) {
    [$isInDeveloppment, $isInProduction] = ServiceConfigurationLibrary::EnvDetermination();
    [$response, $code] = new ErrorFormatMiddleware()->ErrorFormating($th, $isInProduction, $isInDeveloppment);
    $emitter->emit(new JsonResponse($response, status: $code));
}
