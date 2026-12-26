<?php

declare(strict_types=1);

namespace App\Cart;

use App\Entity\Product;

/**
 * Un produit du panier et sa quantité.
 */
final readonly class CartLine
{
    public const int MAX_QUANTITY = 99;

    public function __construct(
        public Product $product,
        public int $quantity,
    ) {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \InvalidArgumentException(\sprintf('Quantité hors limites : %d.', $quantity));
        }
    }

    public function totalCents(): int
    {
        return $this->product->getPriceCents() * $this->quantity;
    }
}
