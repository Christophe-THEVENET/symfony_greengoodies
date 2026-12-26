<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\RateLimiter\AbstractRequestRateLimiter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

use function Symfony\Component\String\u;

/**
 * Plafonds de connexion, pour le formulaire et pour l'API : par visiteur, et par compte quelles que soient les adresses
 * IP. Avec le premier seul, trente machines essayaient trente mots de passe sur le même compte.
 */
final class LoginRateLimiter extends AbstractRequestRateLimiter
{
    public function __construct(
        private readonly RateLimiterFactoryInterface $loginPerVisitorLimiter,
        private readonly RateLimiterFactoryInterface $loginPerAccountLimiter,
    ) {
    }

    protected function getLimiters(Request $request): array
    {
        $username = (string) $request->attributes->get(SecurityRequestAttributes::LAST_USERNAME, '');

        return [
            $this->loginPerVisitorLimiter->create($request->getClientIp()),
            // Majuscules, accents et espaces ne donnent pas droit à d'autres essais
            $this->loginPerAccountLimiter->create(hash('xxh128', u($username)->ascii()->lower()->trim()->toString())),
        ];
    }
}
