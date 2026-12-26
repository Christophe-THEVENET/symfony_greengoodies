<?php

declare(strict_types=1);

namespace App\Entity;

use App\Account\AddressInput;
use Doctrine\ORM\Mapping as ORM;

/**
 * Adresse de livraison d'un membre. User tient la règle « une seule adresse par défaut ».
 */
#[ORM\Entity]
class Address
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60)]
    private string $label;

    #[ORM\Column(length: 255)]
    private string $line1;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $line2;

    #[ORM\Column(length: 10)]
    private string $postalCode;

    #[ORM\Column(length: 100)]
    private string $city;

    #[ORM\Column(length: 100)]
    private string $country;

    #[ORM\Column]
    private bool $isDefault = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'addresses')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        AddressInput $input,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->update($input);
    }

    public function update(AddressInput $input): void
    {
        $this->label = $input->label;
        $this->line1 = $input->line1;
        $this->line2 = $input->line2;
        $this->postalCode = $input->postalCode;
        $this->city = $input->city;
        $this->country = $input->country;
    }

    /**
     * Passer par User::makeDefault(), qui retire cette marque aux autres adresses.
     */
    public function markAsDefault(bool $isDefault): void
    {
        $this->isDefault = $isDefault;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getLine1(): string
    {
        return $this->line1;
    }

    public function getLine2(): ?string
    {
        return $this->line2;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
