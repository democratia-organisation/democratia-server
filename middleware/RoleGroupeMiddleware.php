<?php

namespace Koyok\democratia\middleware;

use Koyok\democratia\data\query\Api;
use Koyok\democratia\lib\CodeDeRetourApi;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};

final class RoleGroupeMiddleware implements MiddlewareInterface
{
    public function __construct(private int $id_role) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $api = new Api;
        $stream = $request->getBody();
        $idInternaute = $stream->getContents()['id_internaute'];
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $tab = $api->execute([$idInternaute], "SELECT nom_role FROM infos_membre ifo WHERE id_internaute = (UUID_TO_BIN(?,1) and id_role = $this->id_role");
        if (\count($tab) == 0) {
            throw new \Exception('Opération interdite', CodeDeRetourApi::Forbidden->value);
        }

        return $handler->handle($request);
    }
}
