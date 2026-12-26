<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final readonly class MemberRegistration
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MemberPassword $password,
    ) {
    }

    public function register(RegistrationInput $input): User
    {
        $member = new User($input->email, $input->firstname, $input->lastname);
        $this->entityManager->persist($member);
        $this->password->change($member, (string) $input->plainPassword);

        return $member;
    }
}
