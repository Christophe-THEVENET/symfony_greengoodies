<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use App\Repository\NewsletterSubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Suppression d'un compte à la demande du membre : tout ce qui le concerne part avec lui.
 */
final readonly class AccountRemoval
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private NewsletterSubscriptionRepository $subscriptions,
    ) {
    }

    public function remove(User $member): void
    {
        $subscription = $this->subscriptions->findOneBy(['email' => $member->getEmail()]);
        if (null !== $subscription) {
            $this->entityManager->remove($subscription);
        }

        // Adresses, commandes et panier suivent (cascade de l'entité)
        $this->entityManager->remove($member);
        $this->entityManager->flush();
    }
}
