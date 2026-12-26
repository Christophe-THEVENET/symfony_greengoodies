<?php

declare(strict_types=1);

namespace App\Order;

use App\Cart\Cart;
use App\Cart\CartLine;
use App\Entity\Order;
use App\Entity\User;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Lock\LockFactory;

/**
 * Commande en brouillon d'un membre : son panier, enregistré jusqu'au paiement.
 */
final readonly class DraftOrders
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OrderRepository $orders,
        private LockFactory $lockFactory,
        private ClockInterface $clock,
    ) {
    }

    public function find(User $member): ?Order
    {
        return $this->orders->findDraftOf($member);
    }

    public function cartOf(User $member): Cart
    {
        return self::toCart($this->find($member));
    }

    /**
     * Un membre à la fois : deux appareils qui ajoutent au même instant créaient deux brouillons, ou l'un effaçait
     * l'ajout de l'autre.
     *
     * @param \Closure(Cart): void $change
     */
    public function update(User $member, \Closure $change): Cart
    {
        $lock = $this->lockFactory->createLock('panier-'.$member->getId());
        $lock->acquire(true);

        try {
            $draft = $this->find($member);
            $cart = self::toCart($draft);
            $change($cart);

            if ($cart->isEmpty()) {
                if (null !== $draft) {
                    $this->entityManager->remove($draft);
                }
            } else {
                $draft ??= new Order($member, $this->clock->now());
                $draft->fillFrom($cart);
                $this->entityManager->persist($draft);
            }
            $this->entityManager->flush();

            return $cart;
        } finally {
            $lock->release();
        }
    }

    public static function toCart(?Order $order): Cart
    {
        $cart = new Cart();
        foreach ($order?->getItems() ?? [] as $item) {
            // Un produit retiré de la vente quitte les paniers
            if (null !== $item->getProduct()) {
                $cart->add($item->getProduct(), max(1, min($item->getQuantity(), CartLine::MAX_QUANTITY)));
            }
        }

        return $cart;
    }
}
