<?php

declare(strict_types=1);

namespace App\Cart;

/**
 * Panier envoyé aux scripts de la page : montants en centimes, mis en forme par le navigateur.
 */
final readonly class CartOutput
{
    /**
     * @param array<int, int> $lines total de chaque ligne, en centimes, par numéro de produit
     */
    private function __construct(
        public int $count,
        public array $lines,
        public int $subtotalCents,
        public int $shippingCents,
        public int $discountCents,
        public int $totalCents,
        public int $missingForFreeShippingCents,
    ) {
    }

    public static function of(Cart $cart): self
    {
        $lines = [];
        foreach ($cart->lines() as $line) {
            $lines[(int) $line->product->getId()] = $line->totalCents();
        }

        return new self(
            $cart->count(),
            $lines,
            $cart->subtotalCents(),
            $cart->shippingCents(),
            $cart->discountCents(),
            $cart->totalCents(),
            $cart->missingForFreeShippingCents(),
        );
    }
}
