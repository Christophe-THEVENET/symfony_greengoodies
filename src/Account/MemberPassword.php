<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class MemberPassword
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    /**
     * Ferme aussi les sessions ouvertes ailleurs : elles gardent une empreinte de l'ancien mot de passe.
     */
    public function change(User $member, #[\SensitiveParameter] string $password): void
    {
        $member->setPassword($this->passwordHasher->hashPassword($member, $password));
        $this->entityManager->flush();
    }
}
