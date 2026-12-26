<?php

declare(strict_types=1);

namespace App\Api;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

/**
 * Trop d'essais de connexion à l'API : 429, là où le paquet JWT répondrait 401 comme pour un mauvais mot de passe.
 */
#[AsEventListener(event: Events::AUTHENTICATION_FAILURE)]
final class LoginThrottledListener
{
    public function __invoke(AuthenticationFailureEvent $event): void
    {
        $exception = $event->getException();
        if (!$exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return;
        }

        $minutes = (int) ($exception->getMessageData()['%minutes%'] ?? 1);
        $event->setResponse(new JsonResponse(
            ['error' => 'Trop de requêtes. Réessayez plus tard.', 'code' => Response::HTTP_TOO_MANY_REQUESTS],
            Response::HTTP_TOO_MANY_REQUESTS,
            ['Retry-After' => max(1, $minutes) * 60],
        ));
    }
}
