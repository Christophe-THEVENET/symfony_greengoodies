<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Product;
use App\Money\Cents;

/**
 * Produit vu par l'API publique. Ces noms de champs sont utilisés par des programmes extérieurs : ne pas les changer.
 */
final readonly class ProductOutput
{
    private function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public string $shortDescription,
        // En euros, contrairement au reste du code
        public float $price,
        public string $picture,
        public string $fullDescription,
    ) {
    }

    public static function of(Product $product): self
    {
        return new self(
            (int) $product->getId(),
            $product->getName(),
            $product->getSlug(),
            $product->getShortDescription(),
            (float) Cents::toEuros($product->getPriceCents()),
            $product->getImageFilename(),
            $product->getLongDescription(),
        );
    }
}
