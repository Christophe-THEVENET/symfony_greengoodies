<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\Address;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Money\Cents;
use App\Repository\NewsletterSubscriptionRepository;
use App\Repository\OrderRepository;

/**
 * Tout ce que le site sait d'un membre, dans un format réutilisable (droit à la portabilité, RGPD).
 */
final readonly class PersonalDataExport
{
    public function __construct(
        private OrderRepository $orders,
        private NewsletterSubscriptionRepository $subscriptions,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(User $member): array
    {
        return [
            'compte' => [
                'email' => $member->getEmail(),
                'prenom' => $member->getFirstname(),
                'nom' => $member->getLastname(),
                'cree_le' => $member->getCreatedAt()->format(\DATE_ATOM),
                'newsletter' => $this->subscriptions->isSubscribed($member->getEmail()),
            ],
            'adresses' => $member->getAddresses()->map(static fn (Address $address): array => [
                'libelle' => $address->getLabel(),
                'ligne_1' => $address->getLine1(),
                'ligne_2' => $address->getLine2(),
                'code_postal' => $address->getPostalCode(),
                'ville' => $address->getCity(),
                'pays' => $address->getCountry(),
            ])->getValues(),
            'commandes' => array_map(static fn (Order $order): array => [
                'numero' => $order->getOrderNumber(),
                'payee_le' => $order->getPaidAt()?->format(\DATE_ATOM),
                'total_euros' => Cents::toEuros($order->getTotalCents()),
                'articles' => $order->getItems()->map(static fn (OrderItem $item): array => [
                    'produit' => $item->getProductName(),
                    'quantite' => $item->getQuantity(),
                    'total_euros' => Cents::toEuros($item->getTotalPriceCents()),
                ])->getValues(),
            ], $this->orders->findPaidOf($member)),
        ];
    }
}
