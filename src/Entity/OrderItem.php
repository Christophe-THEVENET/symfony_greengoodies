<?php

declare(strict_types=1);

namespace App\Entity;

use App\Cart\CartLine;
use App\Money\Cents;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne d'une commande. Le nom et le prix du produit y sont recopiés : une facture ne change pas quand le catalogue
 * change.
 */
#[ORM\Entity]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    private ?Product $product;

    #[ORM\Column(length: 255)]
    private string $productName;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $productImage;

    #[ORM\Column]
    private int $quantity;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $unitPrice;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalPrice;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'items')]
        #[ORM\JoinColumn(name: 'order_ref_id', nullable: false, onDelete: 'CASCADE')]
        private Order $order,
        CartLine $line,
    ) {
        $this->product = $line->product;
        $this->productName = $line->product->getName();
        $this->productImage = $line->product->getImageFilename();
        $this->quantity = $line->quantity;
        $this->unitPrice = Cents::toEuros($line->product->getPriceCents());
        $this->totalPrice = Cents::toEuros($line->totalCents());
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getProductImage(): ?string
    {
        return $this->productImage;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPriceCents(): int
    {
        return Cents::fromEuros($this->unitPrice);
    }

    public function getTotalPriceCents(): int
    {
        return Cents::fromEuros($this->totalPrice);
    }
}
