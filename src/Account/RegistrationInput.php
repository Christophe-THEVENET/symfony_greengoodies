<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use App\Validator\StrongPassword;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Saisie du formulaire d'inscription.
 */
#[UniqueEntity(fields: ['email'], entityClass: User::class, message: 'Un compte avec cet email existe déjà.')]
final class RegistrationInput
{
    #[Assert\NotBlank(message: 'Le prénom ne peut pas être vide.')]
    #[Assert\Length(max: 255)]
    public string $firstname = '';

    #[Assert\NotBlank(message: 'Le nom de famille ne peut pas être vide.')]
    #[Assert\Length(max: 255)]
    public string $lastname = '';

    #[Assert\NotBlank(message: 'L\'email ne peut pas être vide.')]
    #[Assert\Email(message: 'L\'email n\'est pas valide.')]
    #[Assert\Length(max: 180)]
    public string $email = '';

    // Null si les deux champs sont vides (RepeatedType)
    #[StrongPassword]
    public ?string $plainPassword = null;

    #[Assert\IsTrue(message: 'Vous devez accepter nos conditions.')]
    public bool $agreeTerms = false;
}
