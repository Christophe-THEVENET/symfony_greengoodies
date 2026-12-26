<?php

declare(strict_types=1);

namespace App\Payment;

use App\Http\UserFacingException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le prestataire de paiement ne répond pas, ou refuse la demande.
 */
final class PaymentUnavailableException extends UserFacingException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct(Response::HTTP_BAD_GATEWAY, 'checkout.payment_error', $previous);
    }
}
