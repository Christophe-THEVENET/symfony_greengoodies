<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Order;
use App\Payment\Payment;
use App\Payment\PaymentGateway;
use App\Payment\PaymentStatus;
use App\Payment\PaymentUnavailableException;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Faux prestataire : tout paiement préparé est payé, sauf si le test en décide autrement. Les paiements sont gardés dans
 * le cache, pour être retrouvés d'une requête à l'autre, y compris par le serveur des tests navigateur.
 */
final class FakePaymentGateway implements PaymentGateway
{
    public static bool $isDown = false;

    public function __construct(private readonly CacheItemPoolInterface $cache)
    {
    }

    public function create(Order $order, int $amountCents): Payment
    {
        self::assertUp();
        $id = 'pi_'.bin2hex(random_bytes(12));

        return $this->store(new Payment(
            $id,
            $amountCents,
            PaymentStatus::Succeeded,
            (int) $order->getId(),
            (int) $order->getUser()->getId(),
            $id.'_secret_test',
        ));
    }

    public function find(string $id): Payment
    {
        self::assertUp();
        $payment = $this->cache->getItem($id)->get();

        return $payment instanceof Payment ? $payment : throw new PaymentUnavailableException();
    }

    public function settle(string $id, PaymentStatus $status): void
    {
        $payment = $this->find($id);
        $this->store(new Payment($id, $payment->amountCents, $status, $payment->orderId, $payment->memberId));
    }

    private function store(Payment $payment): Payment
    {
        $this->cache->save($this->cache->getItem($payment->id)->set($payment)->expiresAfter(600));

        return $payment;
    }

    private static function assertUp(): void
    {
        if (self::$isDown) {
            throw new PaymentUnavailableException();
        }
    }
}
