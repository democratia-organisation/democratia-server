<?php

declare(strict_types=1);

namespace Koyok\democratia\middleware;

use Laminas\Diactoros\Response\EmptyResponse;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};

final class CorsMiddleware implements MiddlewareInterface
{
    /** @param string[] $allowedOrigins */
    public function __construct(private array $allowedOrigins) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $origin = $request->getHeaderLine('Origin');
        $isAllowed = \in_array($origin, $this->allowedOrigins, true);

        // Réponse immédiate au preflight OPTIONS
        if ($request->getMethod() === 'OPTIONS') {
            $response = new EmptyResponse(204);

            return $isAllowed ? $this->withCorsHeaders($response, $origin) : $response;
        }

        $response = $handler->handle($request);

        return $isAllowed ? $this->withCorsHeaders($response, $origin) : $response;
    }

    private function withCorsHeaders(ResponseInterface $response, string $origin): ResponseInterface
    {
        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Credentials', 'true')
            ->withHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type, X-Client-Platform')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Vary', 'Origin');
    }
}
