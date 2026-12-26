<?php

declare(strict_types=1);

namespace App\Cart;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Le panier rempli avant la connexion suit le membre.
 */
#[AsEventListener(dispatcher: 'security.event_dispatcher.main')]
final readonly class CartHandoverListener
{
    public function __construct(private CartStorage $cartStorage)
    {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $member = $event->getUser();
        if ($member instanceof User) {
            $this->cartStorage->handOverTo($member);
        }
    }
}
