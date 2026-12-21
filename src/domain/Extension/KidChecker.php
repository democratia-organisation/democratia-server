<?php

namespace Koyok\democratia\domain\Extension;

use Jose\Component\Checker\{ClaimChecker, InvalidClaimException};

final class KidChecker implements ClaimChecker
{
    public function checkClaim(mixed $value): void
    {
        if (! \is_string($value)) {
            throw new InvalidClaimException('Le kid est invalide', 'kid', $value);
        }
        if (\is_string($value) && $value === 'key-2026-v3') {
            return;
        }
    }

    public function supportedClaim(): string
    {
        return 'kid';
    }
}
