<?php

namespace Koyok\democratia\lib;

function buildRefreshCookie(string $rawToken = '', int $maxAgeSeconds = 0): string
{
    [$isDev, $isProd] = ServiceConfigurationLibrary::EnvDetermination();
    // TODO : si tous les cookies sont bloquées, alors le détecter et mettre un message client
    $brutString = $isDev ? 'rt=%s; Max-Age=%d; Path=/auth; HttpOnly; Secure; SameSite=None'
        : ($isProd ? 'rt=%s; Max-Age=%d; Path=/auth; HttpOnly; Secure; SameSite=Strict' : throw new \Exception('Error Processing Request', CodeDeRetourApi::Malicious->value));

    return \sprintf(
        $brutString,
        $rawToken,
        $maxAgeSeconds
    );
}
