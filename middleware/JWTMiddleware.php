<?php

namespace Koyok\democratia\middleware;

use Exception;
use Koyok\democratia\domain\Extension\SubjectChecker;
use Koyok\democratia\lib\{CodeDeRetourApi, JwtChecker, ServiceConfigurationLibrary};
use Koyok\democratia\routes\Router;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};

final class JWTMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $value = $this->JWTConfiguration($request);
        if (\is_string($value)) {
            $request = $request->withAttribute(Router::$JWT_ATTRIBUTE, $value);

            return $handler->handle($request);
        } else {
            return $handler->handle($request);
        }
    }

    private function JWTConfiguration(ServerRequestInterface $request): mixed
    {
        $header = getallheaders();
        [$isInDeveloppment, $isInProduction] = ServiceConfigurationLibrary::EnvDetermination();
        $path = $request->getUri()->getPath();
        $uri = $request->getUri()->getHost();
        $stream = $request->getBody();
        $content = $stream->getContents();
        $body = json_decode($content, true);
        $client = $request->getServerParams()['REMOTE_ADDR'];
        $jwtChecker = new JwtChecker($uri, $client);
        if ($path == '/users/login' || $path == '/users/refresh') {
            if ($stream->isSeekable()) {
                $stream->rewind();
            }

            return null;
        } elseif (empty($header['Authorization'])) {
            if ($path == '/dashboard') {
                if ($isInDeveloppment || $isInProduction) {
                    ServiceConfigurationLibrary::Dashboard($isInProduction);

                    return null;
                } else {
                    throw new Exception('Entête incorrect', CodeDeRetourApi::Malicious->value);
                }
            } else {
                throw new Exception('Entête incorrect', CodeDeRetourApi::Unauthorized->value);
            }
        } else {
            if ($stream->isSeekable()) {
                $stream->rewind();
            }
            $jwtChecker->arrayChecker[3] = new SubjectChecker;
            $jwtChecker->CheckJWT($header);

            return $jwtChecker->GetPayload()['sub'];
        }
    }
}
