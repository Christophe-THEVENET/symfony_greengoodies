<?php

declare(strict_types=1);

namespace App\Cart;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Quantité demandée par la page produit ou la page panier.
 */
final class QuantityInput
{
    #[Assert\Range(
        notInRangeMessage: 'La quantité doit être comprise entre {{ min }} et {{ max }}.',
        min: 1,
        max: CartLine::MAX_QUANTITY,
    )]
    public int $quantity = 1;
}
