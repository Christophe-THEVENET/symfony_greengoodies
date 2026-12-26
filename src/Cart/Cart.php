<?php

declare(strict_types=1);

namespace App\Cart;

use App\Entity\Product;

/**
 * Panier et règles commerciales de la boutique : port offert dès 49 €, remise éco de 10 %. Seul endroit où un montant
 * à payer est calculé.
 */
final class Cart
{
    public const int FREE_SHIPPING_FROM_CENTS = 4900;
    public const int SHIPPING_CENTS = 490;
    public const int ECO_DISCOUNT_PERCENT = 10;

    /** @var array<int, CartLine> par numéro de produit */
    private array $lines = [];

    /**
     * Ajoute un produit. Au-delà de la quantité maximale par produit, le surplus est ignoré.
     */
    public function add(Product $product, int $quantity): void
    {
        $current = $this->lines[(int) $product->getId()]->quantity ?? 0;

        $this->put($product, min($current + $quantity, CartLine::MAX_QUANTITY));
    }

    public function changeQuantity(int $productId, int $quantity): void
    {
        if (isset($this->lines[$productId])) {
            $this->put($this->lines[$productId]->product, $quantity);
        }
    }

    public function remove(int $productId): void
    {
        unset($this->lines[$productId]);
    }

    public function clear(): void
    {
        $this->lines = [];
    }

    /**
     * @return list<CartLine>
     */
    public function lines(): array
    {
        return array_values($this->lines);
    }

    public function isEmpty(): bool
    {
        return [] === $this->lines;
    }

    public function count(): int
    {
        return array_sum(array_map(static fn (CartLine $line): int => $line->quantity, $this->lines));
    }

    public function subtotalCents(): int
    {
        return array_sum(array_map(static fn (CartLine $line): int => $line->totalCents(), $this->lines));
    }

    public function shippingCents(): int
    {
        return $this->isEmpty() || $this->subtotalCents() >= self::FREE_SHIPPING_FROM_CENTS ? 0 : self::SHIPPING_CENTS;
    }

    /**
     * Remise arrondie au centime le plus proche.
     */
    public function discountCents(): int
    {
        return intdiv($this->subtotalCents() * self::ECO_DISCOUNT_PERCENT + 50, 100);
    }

    public function totalCents(): int
    {
        return $this->subtotalCents() + $this->shippingCents() - $this->discountCents();
    }

    /**
     * Ce qu'il manque pour le port offert.
     */
    public function missingForFreeShippingCents(): int
    {
        return max(0, self::FREE_SHIPPING_FROM_CENTS - $this->subtotalCents());
    }

    private function put(Product $product, int $quantity): void
    {
        $this->lines[(int) $product->getId()] = new CartLine($product, $quantity);
    }
}
