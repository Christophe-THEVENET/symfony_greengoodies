<?php

declare(strict_types=1);

namespace App\Entity;

use App\Cart\Cart;
use App\Money\Cents;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Commande d'un membre. D'abord un brouillon, qui suit son panier ; au paiement, elle reçoit son numéro, son montant et
 * son adresse de livraison, puis ne change plus.
 */
#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalAmount = '0.00';

    // Faux : brouillon ; vrai : commande payée
    #[ORM\Column]
    private bool $isValid = false;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $orderNumber = null;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripePaymentIntentId = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    // Adresse de livraison recopiée au paiement : la modifier ensuite dans le compte ne change pas la facture
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $shippingLabel = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shippingLine1 = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shippingLine2 = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $shippingPostalCode = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $shippingCity = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $shippingCountry = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'orders')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->items = new ArrayCollection();
    }

    /**
     * Le brouillon prend le contenu du panier. Un paiement préparé pour l'ancien contenu ne vaut plus.
     */
    public function fillFrom(Cart $cart): void
    {
        $this->assertDraft();

        $this->items->clear();
        foreach ($cart->lines() as $line) {
            $this->items->add(new OrderItem($this, $line));
        }
        $this->totalAmount = Cents::toEuros($cart->subtotalCents());
        $this->stripePaymentIntentId = null;
    }

    public function expectPayment(string $paymentId): void
    {
        $this->assertDraft();

        $this->stripePaymentIntentId = $paymentId;
    }

    public function expects(string $paymentId): bool
    {
        return $paymentId === $this->stripePaymentIntentId;
    }

    public function confirm(string $number, int $paidCents, ?Address $shippingAddress, \DateTimeImmutable $now): void
    {
        $this->assertDraft();

        $this->isValid = true;
        $this->orderNumber = $number;
        $this->totalAmount = Cents::toEuros($paidCents);
        $this->paidAt = $now;
        $this->shippingLabel = $shippingAddress?->getLabel();
        $this->shippingLine1 = $shippingAddress?->getLine1();
        $this->shippingLine2 = $shippingAddress?->getLine2();
        $this->shippingPostalCode = $shippingAddress?->getPostalCode();
        $this->shippingCity = $shippingAddress?->getCity();
        $this->shippingCountry = $shippingAddress?->getCountry();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function isPaid(): bool
    {
        return $this->isValid;
    }

    public function getOrderNumber(): ?string
    {
        return $this->orderNumber;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function getSubtotalCents(): int
    {
        return array_sum($this->items->map(static fn (OrderItem $item): int => $item->getTotalPriceCents())->toArray());
    }

    /**
     * Montant payé, port et remise compris.
     */
    public function getTotalCents(): int
    {
        return Cents::fromEuros($this->totalAmount);
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Les premières commandes, d'avant le paiement en ligne, n'ont que leur date de création.
     */
    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt ?? ($this->isValid ? $this->createdAt : null);
    }

    public function getShippingLabel(): ?string
    {
        return $this->shippingLabel;
    }

    public function getShippingLine1(): ?string
    {
        return $this->shippingLine1;
    }

    public function getShippingLine2(): ?string
    {
        return $this->shippingLine2;
    }

    public function getShippingPostalCode(): ?string
    {
        return $this->shippingPostalCode;
    }

    public function getShippingCity(): ?string
    {
        return $this->shippingCity;
    }

    public function getShippingCountry(): ?string
    {
        return $this->shippingCountry;
    }

    private function assertDraft(): void
    {
        if ($this->isValid) {
            throw new \LogicException(\sprintf('La commande %s est payée : elle ne change plus.', $this->orderNumber));
        }
    }
}
