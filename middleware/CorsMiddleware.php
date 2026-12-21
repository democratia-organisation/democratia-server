<?php

declare(strict_types=1);

namespace Koyok\democratia\middleware;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};

final class CorsMiddleware implements MiddlewareInterface
{
    /** @param string[] $allowedOrigins */
    public function __construct(private array $allowedOrigins) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {

        $origin = $request->getHeaderLine('Origin');
        $response = $handler->handle($request);

        return $this->IsAllowed($request, $this->allowedOrigins, $origin) ? $this->withCorsHeaders($response, $origin) : $response;
    }

    public static function withCorsHeaders(ResponseInterface $response, string $origin): ResponseInterface
    {
        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Credentials', 'true')
            ->withHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type, X-Client-Platform')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Vary', 'Origin');
    }

    public static function IsAllowed(ServerRequestInterface $request, array $allowedOrigins, string $origin): bool
    {

        return \in_array($origin, $allowedOrigins, true);
    }
}
