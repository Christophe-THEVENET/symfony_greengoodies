<?php

declare(strict_types=1);

namespace App\Order;

use App\Entity\Order;
use App\Entity\User;
use App\Http\UserFacingException;
use App\Payment\Payment;
use App\Payment\PaymentGateway;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Paiement d'une commande : du panier au numéro de commande.
 */
final readonly class OrderPayment
{
    public function __construct(
        private PaymentGateway $gateway,
        private DraftOrders $draftOrders,
        private OrderRepository $orders,
        private OrderNumberGenerator $numbers,
        private EntityManagerInterface $entityManager,
        private LockFactory $lockFactory,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Prépare le paiement du panier. Le montant est calculé ici, jamais reçu du navigateur.
     */
    public function start(User $member): Payment
    {
        $order = $this->draftOrders->find($member) ?? throw new UserFacingException(Response::HTTP_CONFLICT, 'cart.empty');
        if (null === $member->getDefaultAddress()) {
            throw new UserFacingException(Response::HTTP_CONFLICT, 'checkout.address_required');
        }

        $payment = $this->gateway->create($order, DraftOrders::toCart($order)->totalCents());
        $order->expectPayment($payment->id);
        $this->entityManager->flush();

        return $payment;
    }

    /**
     * Au retour du prestataire : valide la commande si elle est vraiment payée, et la rend. Null : paiement incomplet.
     *
     * Le prestataire fait foi, pas l'adresse de la page. Le paiement doit être celui préparé pour le contenu actuel du
     * panier, au centime près : sinon, on payait un petit panier avant de le remplir.
     */
    public function confirm(User $member, string $paymentId): ?Order
    {
        $payment = $this->gateway->find($paymentId);
        $order = $this->orders->find($payment->orderId);
        if (null === $order || $payment->memberId !== $member->getId() || $order->getUser() !== $member) {
            throw new AccessDeniedException('Ce paiement est celui d’un autre membre.');
        }

        // Un seul numéro attribué à la fois, et une page rechargée ne valide pas deux fois
        $lock = $this->lockFactory->createLock('numero-de-commande');
        $lock->acquire(true);

        try {
            $this->entityManager->refresh($order);
            if ($order->isPaid()) {
                return $order;
            }
            if (!$payment->status->isAccepted()) {
                return null;
            }
            if (!$order->expects($payment->id) || DraftOrders::toCart($order)->totalCents() !== $payment->amountCents) {
                $this->logger->critical('Paiement reçu pour un autre contenu du panier : commande non validée.', [
                    'commande' => $order->getId(),
                    'paiement' => $payment->id,
                ]);

                return null;
            }

            $order->confirm($this->numbers->next(), $payment->amountCents, $member->getDefaultAddress(), $this->clock->now());
            $this->entityManager->flush();

            return $order;
        } finally {
            $lock->release();
        }
    }
}
