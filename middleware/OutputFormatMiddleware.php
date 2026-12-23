<?php

namespace Koyok\democratia\middleware;

use Koyok\democratia\data\query\Api;
use Laminas\Diactoros\StreamFactory;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};

final class OutputFormatMiddleware implements MiddlewareInterface
{
    public function __construct(private Api $api) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $response = $this->OutputFormating($response);

        return $response;
    }

    public function OutputFormating(ResponseInterface $response): ResponseInterface
    {
        $body = json_decode($response->getBody(), true);
        $this->api->valeurRetourne = $body;
        $retour = $this->api->getTabRetour();
        $stream = new StreamFactory()->createStream(json_encode($retour, JSON_THROW_ON_ERROR));

        return $response->withBody($stream);

    }
}
