<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Compound;

/**
 * Mot de passe assez long et difficile à deviner. La longueur protège mieux que des caractères imposés : « Password1! »
 * passait l'ancienne règle, une phrase de quarante caractères était refusée.
 */
#[\Attribute]
final class StrongPassword extends Compound
{
    public const int MIN_LENGTH = 12;

    private const string WEAK = 'Ce mot de passe est trop facile à deviner. Essayez trois ou quatre mots sans rapport entre eux.';

    /**
     * @param array<string, mixed> $options
     *
     * @return list<Constraint>
     */
    protected function getConstraints(array $options): array
    {
        // Une seule raison affichée à la fois
        return [new Assert\Sequentially([
            new Assert\NotBlank(message: 'Entrez un mot de passe.'),
            new Assert\Length(
                min: self::MIN_LENGTH,
                max: 4096,
                minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
            ),
            new Assert\PasswordStrength(minScore: Assert\PasswordStrength::STRENGTH_WEAK, message: self::WEAK),
            new Assert\Regex(
                pattern: '/azerty|qwerty|12345|mots?.?de.?passe|password|greengoodies/i',
                message: self::WEAK,
                match: false,
            ),
        ])];
    }
}
