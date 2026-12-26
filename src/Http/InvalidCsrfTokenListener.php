<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;

/**
 * Formulaire périmé, ou requête envoyée par un autre site : 403. Symfony y voit une connexion à refaire, et renverrait un
 * membre déjà connecté vers la page de connexion.
 *
 * Avant le pare-feu (priorité 1).
 */
#[AsEventListener(priority: 8)]
final class InvalidCsrfTokenListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if ($event->getThrowable() instanceof InvalidCsrfTokenException) {
            // Sans l'exception d'origine : le pare-feu remonte toute la chaîne et l'y retrouverait
            $event->setThrowable(new AccessDeniedHttpException('Jeton de formulaire invalide.'));
        }
    }
}
