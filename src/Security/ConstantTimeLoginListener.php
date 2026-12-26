<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\PasswordHasher\Exception\InvalidPasswordException;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

/**
 * Un échec de connexion prend le même temps avec ou sans compte. Vérifier un mot de passe est volontairement lent ; pour
 * une adresse inconnue, Symfony n'a rien à vérifier et répondait aussitôt : la durée disait quelles adresses ont un
 * compte. Le même calcul a donc lieu, et son résultat est ignoré.
 */
#[AsEventListener(dispatcher: 'security.event_dispatcher.main')]
#[AsEventListener(dispatcher: 'security.event_dispatcher.login')]
final readonly class ConstantTimeLoginListener
{
    public function __construct(private PasswordHasherFactoryInterface $hashers)
    {
    }

    public function __invoke(LoginFailureEvent $event): void
    {
        $exception = $event->getException();
        if (!$exception instanceof UserNotFoundException && !$exception->getPrevious() instanceof UserNotFoundException) {
            return;
        }
        $credentials = $event->getPassport()?->getBadge(PasswordCredentials::class);
        if (!$credentials instanceof PasswordCredentials || $credentials->isResolved()) {
            return;
        }

        try {
            $this->hashers->getPasswordHasher(User::class)->hash($credentials->getPassword());
        } catch (InvalidPasswordException) {
            // Mot de passe démesuré : refusé sans calcul, comme pour un vrai compte
        }
    }
}
