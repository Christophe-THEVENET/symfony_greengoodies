<?php

declare(strict_types=1);

namespace App\Payment;

/**
 * Un paiement, tel que le prestataire le connaît.
 */
final readonly class Payment
{
    public function __construct(
        public string $id,
        public int $amountCents,
        public PaymentStatus $status,
        public int $orderId,
        public int $memberId,
        // Donné au navigateur pour finir le paiement chez le prestataire
        #[\SensitiveParameter]
        public ?string $clientSecret = null,
    ) {
    }
}
