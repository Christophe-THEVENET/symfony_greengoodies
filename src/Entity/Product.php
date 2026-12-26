<?php

declare(strict_types=1);

namespace App\Entity;

use App\Money\Cents;
use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Produit de la boutique. Aucun écran ne le modifie : le catalogue vient des données de démonstration.
 */
#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    private string $slug;

    // En euros, comme à l'origine : le code n'utilise que getPriceCents()
    #[ORM\Column]
    private float $price;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 255)]
        private string $name,
        #[ORM\Column(type: Types::TEXT)]
        private string $shortDescription,
        #[ORM\Column(type: Types::TEXT)]
        private string $longDescription,
        int $priceCents,
        #[ORM\Column(length: 255)]
        private string $imageFilename,
    ) {
        $this->slug = new AsciiSlugger()->slug($name)->lower()->toString();
        $this->price = (float) Cents::toEuros($priceCents);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getShortDescription(): string
    {
        return $this->shortDescription;
    }

    public function getLongDescription(): string
    {
        return $this->longDescription;
    }

    public function getPriceCents(): int
    {
        return Cents::fromEuros($this->price);
    }

    public function getImageFilename(): string
    {
        return $this->imageFilename;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
