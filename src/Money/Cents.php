<?php

declare(strict_types=1);

namespace App\Money;

/**
 * Le code ne calcule qu'en centimes, avec des entiers : un nombre à virgule perd des centimes en route. La base, elle,
 * garde ses colonnes d'origine en euros ; la conversion se fait ici et nulle part ailleurs.
 */
final class Cents
{
    public static function fromEuros(string|float $euros): int
    {
        return (int) round((float) $euros * 100);
    }

    public static function toEuros(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
