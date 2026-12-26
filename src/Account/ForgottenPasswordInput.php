<?php

declare(strict_types=1);

namespace App\Account;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Saisie du formulaire « mot de passe oublié ».
 */
final class ForgottenPasswordInput
{
    #[Assert\NotBlank(message: 'L\'email ne peut pas être vide.')]
    #[Assert\Email(message: 'L\'email n\'est pas valide.')]
    #[Assert\Length(max: 180)]
    public string $email = '';
}
