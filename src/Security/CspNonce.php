<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Valeur aléatoire, différente à chaque page : seuls les scripts qui la portent s'exécutent (Content Security Policy).
 */
final class CspNonce implements ResetInterface
{
    private ?string $value = null;

    public function get(): string
    {
        return $this->value ??= base64_encode(random_bytes(16));
    }

    public function reset(): void
    {
        $this->value = null;
    }
}
