<?php

declare(strict_types=1);

namespace App\Newsletter;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Adresse saisie dans le formulaire de la newsletter.
 */
final class NewsletterInput
{
    private const string INVALID = 'Entrez une adresse e-mail valide.';

    #[Assert\NotBlank(message: self::INVALID)]
    #[Assert\Email(message: self::INVALID)]
    #[Assert\Length(max: 180, maxMessage: self::INVALID)]
    public string $email = '';
}
