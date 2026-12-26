<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Saisie du profil. L'adresse e-mail n'y est pas : c'est l'identifiant de connexion.
 */
final class ProfileInput
{
    #[Assert\NotBlank(message: 'Le prénom ne peut pas être vide.')]
    #[Assert\Length(max: 255)]
    public string $firstname = '';

    #[Assert\NotBlank(message: 'Le nom de famille ne peut pas être vide.')]
    #[Assert\Length(max: 255)]
    public string $lastname = '';

    public static function of(User $member): self
    {
        $input = new self();
        $input->firstname = $member->getFirstname();
        $input->lastname = $member->getLastname();

        return $input;
    }
}
