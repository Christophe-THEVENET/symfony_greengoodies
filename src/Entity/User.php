<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Membre de la boutique. Son adresse e-mail est son identifiant de connexion : elle ne change pas.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column]
    private bool $apiAccessEnabled = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Order> */
    #[ORM\OneToMany(targetEntity: Order::class, mappedBy: 'user', cascade: ['remove'], orphanRemoval: true)]
    private Collection $orders;

    /** @var Collection<int, Address> */
    #[ORM\OneToMany(targetEntity: Address::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['isDefault' => \SortDirection::Descending, 'createdAt' => \SortDirection::Descending])]
    private Collection $addresses;

    public function __construct(
        #[ORM\Column(length: 180)]
        private string $email,
        #[ORM\Column(length: 255)]
        private string $firstname,
        #[ORM\Column(length: 255)]
        private string $lastname,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->orders = new ArrayCollection();
        $this->addresses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getUserIdentifier(): string
    {
        \assert('' !== $this->email);

        return $this->email;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * Empreinte du mot de passe, jamais le mot de passe lui-même.
     */
    public function setPassword(#[\SensitiveParameter] string $hash): void
    {
        $this->password = $hash;
    }

    /**
     * Ce que garde la session : de quoi retrouver le membre et voir si son mot de passe a changé, sans l'empreinte
     * elle-même.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [
            "\0".self::class."\0id" => $this->id,
            "\0".self::class."\0email" => $this->email,
            "\0".self::class."\0roles" => $this->roles,
            "\0".self::class."\0password" => hash('crc32c', $this->password),
        ];
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // Exigée par l'interface jusqu'à Symfony 8 : aucun mot de passe en clair n'est gardé ici
    }

    public function getFirstname(): string
    {
        return $this->firstname;
    }

    public function getLastname(): string
    {
        return $this->lastname;
    }

    public function rename(string $firstname, string $lastname): void
    {
        $this->firstname = $firstname;
        $this->lastname = $lastname;
    }

    public function isApiAccessEnabled(): bool
    {
        return $this->apiAccessEnabled;
    }

    public function toggleApiAccess(): void
    {
        $this->apiAccessEnabled = !$this->apiAccessEnabled;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return Collection<int, Order>
     */
    public function getOrders(): Collection
    {
        return $this->orders;
    }

    /**
     * @return Collection<int, Address>
     */
    public function getAddresses(): Collection
    {
        return $this->addresses;
    }

    public function addAddress(Address $address): void
    {
        $this->addresses->add($address);
    }

    public function removeAddress(Address $address): void
    {
        $this->addresses->removeElement($address);
    }

    /**
     * Une seule adresse par défaut à la fois.
     */
    public function makeDefault(Address $default): void
    {
        foreach ($this->addresses as $address) {
            $address->markAsDefault($address === $default);
        }
    }

    /**
     * Adresse de livraison : celle par défaut, sinon la première.
     */
    public function getDefaultAddress(): ?Address
    {
        return $this->addresses->findFirst(static fn (int $key, Address $address): bool => $address->isDefault())
            ?? ($this->addresses->first() ?: null);
    }
}
