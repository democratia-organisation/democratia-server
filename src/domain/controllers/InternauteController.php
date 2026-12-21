<?php

namespace Koyok\democratia\domain\controllers;

use Koyok\democratia\data\query\Api;
use Koyok\democratia\lib\{CodeDeRetourApi, DeleteMethode, PatchMethode, PostMethode};
use Koyok\democratia\lib\JwtChecker;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ServerRequestInterface;

use function Koyok\democratia\lib\buildRefreshCookie;

final class InternauteController
{
    public function __construct(private Api $api) {}

    public function GetGroupe(ServerRequestInterface $request, array $args): array
    {
        // tableau recré afin d'avoir une clé qui soit 0 et non idInternaute
        return $this->api->execute([$args['idInternaute']], 'SELECT BIN_TO_UUID(g.id_groupe) AS id_groupe, nom_groupe, budget, couleur_groupe, image, nb_signalement, nbj_dft_discuss, nbj_dft_vote FROM groupe g INNER JOIN infos_membre ifo ON g.id_groupe = ifo.id_groupe WHERE id_internaute=uuid_to_bin(?,1)');
    }

    public function GetMailDoublon(ServerRequestInterface $request, array $args): array
    {
        return $this->api->execute([$args['email']], 'SELECT COUNT(courriel) FROM internaute WHERE courriel=?');
    }

    public function Login(ServerRequestInterface $request, array $body): mixed
    {
        if (\count($body) === 0) {
            $body = \array_values(json_decode($request->getBody()->getContents(), true));
        }

        $user = $this->api->execute($body, 'SELECT nom_internaute, prenom_internaute, adresse_postale, courriel, bin_to_uuid(id_internaute, 1) as id_internaute, hashageMDP FROM internaute WHERE courriel=? AND hashageMDP=?');
        if (empty($user)) {
            throw new \Exception('Error Processing Request', CodeDeRetourApi::BadRequest->value);
        }
        $client = $request->getServerParams()['REMOTE_ADDR'];
        $uri = $request->getUri()->getHost();
        $jwtChecker = new JwtChecker($uri, $client);
        $keys = $jwtChecker->GenerateKey($body[0]);
        if ($request->getHeaderLine('X-Client-Platform') === 'native') {
            return new JsonResponse([...$keys['data'], 'internaute' => $user['data'][0]]);
        } elseif ($request->getHeaderLine('X-Client-Platform') === 'web') {

            $finalKeys = ['accessToken' => $keys['data']['accessToken'], 'internaute' => $user['data'][0]];
            $rawRefresh = $keys['data']['refreshToken'];
            $tokenHash = hash('sha256', $rawRefresh);
            $expiresAt = (new \DateTimeImmutable('+14 days'))->format('Y-m-d H:i:s');
            $this->api->execute([$user['id_internaute'], $tokenHash, $expiresAt], 'INSERT INTO refresh_tokens (id_internaute, token_hash, expires_at) VALUES (?, ?, ?)');

            return new JsonResponse($finalKeys)->withAddedHeader('Set-Cookie', buildRefreshCookie($rawRefresh, 14 * 86400));
        } else {
            throw new \Exception('Error Processing Request', 1);
        }
    }

    public function Refresh(ServerRequestInterface $request): mixed
    {
        $body = $request->getBody()->getContents();
        $rawRefreshFromClient = ! empty($request->getCookieParams()['rt']) ? $request->getCookieParams()['rt'] : json_decode($body, true)['refreshToken'];
        $tokenHash = hash('sha256', $rawRefreshFromClient);
        $row = $this->api->execute([$tokenHash], 'SELECT id, id_internaute FROM refresh_tokens WHERE token_hash = ? AND revoked_at IS NULL AND expires_at > NOW()');
        if (! $row) {
            throw new \Exception('Error Processing Request', CodeDeRetourApi::Unauthorized->value);
        }
        $this->api->execute([$tokenHash], 'UPDATE refresh_tokens SET revoked_at = NOW() WHERE token_hash = ?');

        return $this->Login($request, json_decode($body, true));
    }

    public function SupprimerInternaute(ServerRequestInterface $request, array $args): array
    {
        $requete = $this->api->tryGetAction('SupprimerInternaute', DeleteMethode::class);

        return $this->api->execute([$args['idInternaute']], $requete);
    }

    public function GetInternaute(ServerRequestInterface $request, array $args): array
    {
        return $this->api->execute([$args['idInternaute']], 'SELECT prenom_internaute, adresse_postale, courriel, bin_to_uuid(id_internaute, 1) as id_internaute, hashageMDP FROM internaute WHERE id_internaute=uuid_to_bin(?,1)');
    }

    public function CreerInternaute(ServerRequestInterface $request): array
    {
        $requete = $this->api->tryGetAction('CreerUtilisateur', PostMethode::class);

        return $this->api->execute(json_decode($request->getBody()->getContents(), true), $requete);
    }

    public function ModifierInternaute(ServerRequestInterface $request): array
    {
        $requete = $this->api->tryGetAction('ModifInfoInternaute', PatchMethode::class);

        return $this->api->execute(json_decode($request->getBody()->getContents(), true), $requete);
    }
}
