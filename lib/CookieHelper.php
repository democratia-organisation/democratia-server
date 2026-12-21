<?php

namespace Koyok\democratia\lib;

// Helper pour générer le header Set-Cookie
function buildRefreshCookie(string $rawToken = '', int $maxAgeSeconds = 0): string
{
    // Utilisez SameSite=Strict si front et API sont sur le même domaine,
    // ou SameSite=None si les domaines/ports diffèrent (ex: localhost:5001 -> api.local)
    return \sprintf(
        'rt=%s; Max-Age=%d; Path=/auth; HttpOnly; Secure; SameSite=None',
        $rawToken,
        $maxAgeSeconds
    );
}
