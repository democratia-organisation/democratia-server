<?php

namespace Koyok\democratia\domain\controllers;

use Koyok\democratia\data\query\Api;
use Koyok\democratia\lib\{CodeDeRetourApi, DeleteMethode, PatchMethode, PostMethode, ServiceConfigurationLibrary};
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
        $tab = $this->api->execute([$args['email']], 'SELECT COUNT(courriel) FROM internaute WHERE courriel=?');
        if ($tab['data'][0]['COUNT(courriel)'] >= 1) {
            throw new \Exception('Error Processing Request', CodeDeRetourApi::BadRequest->value);
        }
        $tab['data'][0] = [];

        return $tab;
    }

    public function Login(ServerRequestInterface $request, array $body): JsonResponse
    {
        $payload = \count($body) >= 2 ? ['email' => $body['courriel'], 'password' => $body['hashageMDP']] : json_decode($request->getBody()->getContents(), true);
        $email = $payload['email'] ?? null;
        $password = $payload['password'] ?? null;

        if (! $email || ! $password) {
            throw new \Exception('Identifiants manquants', CodeDeRetourApi::BadRequest->value);
        }

        $result = $this->api->execute(
            [$email],
            'SELECT nom_internaute, prenom_internaute, adresse_postale, courriel, bin_to_uuid(id_internaute, 1) AS id_internaute, hashageMDP
            FROM internaute
            WHERE courriel = ?'
        );

        if (empty($result['data'])) {
            throw new \Exception('Identifiants invalides', CodeDeRetourApi::Unauthorized->value);
        }

        $internaute = $result['data'][0];

        $isAuthenticated = false;

        [$isDev, $isProd] = ServiceConfigurationLibrary::EnvDetermination();
        if ($isDev) {
            $isAuthenticated = password_verify($password, $internaute['hashageMDP']) || $internaute['hashageMDP'] == 'root';
        } elseif ($isProd) {
            $isAuthenticated = password_verify($password, $internaute['hashageMDP']);
        }
        if (! $isAuthenticated) {
            throw new \Exception('Identifiants invalides', CodeDeRetourApi::Unauthorized->value);
        }

        // A DECOMMENTER UNE FOIS LE CLIENT CORRIGEE unset($internaute['hashageMDP']);

        $jwtChecker = new JwtChecker;
        $keys = $jwtChecker->GenerateKey($internaute['courriel']);

        $accessToken = $keys['data']['accessToken'];
        $rawRefresh = $keys['data']['refreshToken'];
        $tokenHash = hash('sha256', $rawRefresh);
        $expiresAt = new \DateTimeImmutable('+14 days')->format('Y-m-d H:i:s');

        $this->api->execute(
            [$internaute['id_internaute'], $tokenHash, $expiresAt],
            'INSERT INTO refresh_tokens (id_internaute, token_hash, expires_at) VALUES (uuid_to_bin(?, 1), ?, ?)'
        );

        if ($request->getHeaderLine('X-Client-Platform') === 'native') {
            return new JsonResponse([
                'accessToken' => $accessToken,
                'refreshToken' => $rawRefresh,
                'internaute' => $internaute,
            ]);
        } elseif ($request->getHeaderLine('X-Client-Platform') === 'web') {
            return new JsonResponse([
                'accessToken' => $accessToken,
                'internaute' => $internaute,
            ])->withAddedHeader('Set-Cookie', buildRefreshCookie($rawRefresh, JwtChecker::$REFRESH_TIME));
        } else {
            throw new \Exception('Error Processing Request', CodeDeRetourApi::Malicious->value);
        }

    }

    public function Refresh(ServerRequestInterface $request): JsonResponse
    {
        $body = $request->getBody()->getContents();
        $rawRefreshFromClient = ! empty($request->getCookieParams()['rt']) ? $request->getCookieParams()['rt'] : json_decode($body, true)['refreshToken'];
        $tokenHash = hash('sha256', $rawRefreshFromClient);
        $alreadyHashData = $this->api->execute([$tokenHash], 'SELECT token_hash, r.id_internaute FROM refresh_tokens r INNER JOIN internaute i ON r.id_internaute = i.id_internaute WHERE token_hash = ? AND revoked_at IS NOT NULL');
        if ($alreadyHashData['data']) {
            $this->api->execute([$alreadyHashData['data']['id_internaute']], 'DELETE FROM refresh_tokens WHERE id_internaute = ?');
        }
        $row = $this->api->execute([$tokenHash], 'SELECT nom_internaute, prenom_internaute, adresse_postale, courriel, bin_to_uuid(i.id_internaute, 1) AS id_internaute, hashageMDP
                                                  FROM refresh_tokens r INNER JOIN internaute i ON r.id_internaute = i.id_internaute
                                                  WHERE token_hash = ? AND revoked_at IS NULL AND expires_at > NOW()');
        if (! $row['data'][0]) {
            throw new \Exception('Error Processing Request', CodeDeRetourApi::Unauthorized->value);
        }
        $this->api->execute([$tokenHash], 'UPDATE refresh_tokens SET revoked_at = NOW() WHERE token_hash = ?');

        return $this->Login($request, $row['data'][0]);
    }

    public function Logout(ServerRequestInterface $request): JsonResponse
    {
        $body = $request->getBody()->getContents();
        $rawFreshToken = ! empty($request->getCookieParams()['rt']) ? $request->getCookieParams()['rt'] : json_decode($body, true)['refreshToken'];
        $tokenHash = hash('sha256', $rawFreshToken);
        $response = $this->api->execute([$tokenHash], 'DELETE FROM refresh_tokens WHERE token_hash = ?');
        if ($request->getHeaderLine('X-Client-Platform') === 'native') {
            return new JsonResponse($response);
        } elseif ($request->getHeaderLine('X-Client-Platform') === 'web') {
            return new JsonResponse($response)->withAddedHeader('Set-Cookie', buildRefreshCookie());
        } else {
            throw new \Exception('Error Processing Request', CodeDeRetourApi::Malicious->value);
        }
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
        $content = json_decode($request->getBody()->getContents(), true);

        return $this->api->execute(array_values($content), $requete);
    }

    public function ModifierInternaute(ServerRequestInterface $request): array
    {
        $requete = $this->api->tryGetAction('ModifInfoInternaute', PatchMethode::class);
        $content = json_decode($request->getBody()->getContents(), true);

        return $this->api->execute(array_values($content), $requete);
    }
}
