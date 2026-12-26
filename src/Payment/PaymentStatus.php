<?php

declare(strict_types=1);

namespace App\Payment;

enum PaymentStatus
{
    /** Argent reçu : carte bancaire. */
    case Succeeded;

    /** Accepté, argent en route : PayPal et Klarna. */
    case Processing;

    /** Abandonné, refusé ou pas encore fait. */
    case Incomplete;

    /**
     * Une vraie boutique attendrait l'argent (notification de Stripe) ; cette démonstration valide la commande dès
     * l'accord du moyen de paiement (docs/adr/0003-paiement-stripe.md).
     */
    public function isAccepted(): bool
    {
        return self::Incomplete !== $this;
    }
}
