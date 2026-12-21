<?php

namespace Koyok\democratia\domain\Extension;

use Jose\Component\Checker\{ClaimChecker, InvalidClaimException};

final class SubjectChecker implements ClaimChecker
{
    public function checkClaim(mixed $value): void
    {
        if (! \is_string($value) || trim($value) === '') {
            throw new InvalidClaimException('Le sub est absent ou invalide', 'sub', $value);
        }

        // Optionnel (votre TODO) : vérifier en BDD que l'utilisateur existe toujours et n'est pas banni
    }

    public function supportedClaim(): string
    {
        return 'sub';
    }
}
