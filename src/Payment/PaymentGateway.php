<?php

declare(strict_types=1);

namespace App\Payment;

use App\Entity\Order;

/**
 * Prestataire de paiement. Une interface, parce que les tests ne doivent jamais appeler Stripe.
 */
interface PaymentGateway
{
    /**
     * @throws PaymentUnavailableException
     */
    public function create(Order $order, int $amountCents): Payment;

    /**
     * @throws PaymentUnavailableException
     */
    public function find(string $id): Payment;
}
