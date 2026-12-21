<?php

namespace Koyok\democratia\middleware;

use Koyok\democratia\lib\CodeDeRetourApi;
use Koyok\democratia\Lib\ServiceConfigurationLibrary;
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

        return $this->IsAllowed($request, $this->allowedOrigins, $origin) ? $this->withCorsHeaders($response, $origin) : throw new \Exception('Error Processing Request', CodeDeRetourApi::Forbidden->value);

    }

    public static function withCorsHeaders(ResponseInterface $response, string $origin): ResponseInterface
    {
        [$isDev, $isProd] = ServiceConfigurationLibrary::EnvDetermination();
        if ($isDev) {
            return $response
                ->withHeader('Access-Control-Allow-Origin', $origin)
                ->withHeader('Access-Control-Allow-Credentials', 'true')
                ->withHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type, X-Client-Platform')
                ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
                ->withHeader('Vary', 'Origin');
        } elseif ($isProd) {
            return $response
                ->withHeader('Access-Control-Allow-Origin', $origin)
                ->withHeader('Access-Control-Allow-Credentials', 'true')
                ->withHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type, X-Client-Platform')
                ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
                ->withHeader('Vary', 'Origin')
                ->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
                ->withHeader('X-Content-Type-Options', 'nosniff')
                ->withHeader('X-Frame-Options', 'DENY');

        } else {
            throw new \Exception('Error Processing Request', CodeDeRetourApi::Malicious->value);
        }

    }

    public static function IsAllowed(ServerRequestInterface $request, array $allowedOrigins, string $origin): bool
    {

        return \in_array($origin, $allowedOrigins, true);
    }
}
