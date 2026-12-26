<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class MemberRegistration
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function register(RegistrationInput $input): User
    {
        $member = new User($input->email, $input->firstname, $input->lastname);
        $member->setPassword($this->passwordHasher->hashPassword($member, (string) $input->plainPassword));

        $this->entityManager->persist($member);
        $this->entityManager->flush();

        return $member;
    }
}
