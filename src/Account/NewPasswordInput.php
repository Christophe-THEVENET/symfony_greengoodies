<?php

declare(strict_types=1);

namespace App\Account;

use App\Validator\StrongPassword;

/**
 * Saisie du nouveau mot de passe, après un « mot de passe oublié ».
 */
final class NewPasswordInput
{
    // Null si les deux champs sont vides (RepeatedType)
    #[StrongPassword]
    public ?string $plainPassword = null;
}
