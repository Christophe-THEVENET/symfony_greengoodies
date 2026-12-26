<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Plafond de demandes par visiteur (adresse IP), pour les formulaires ouverts à tous.
 */
final readonly class VisitorThrottle
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    /**
     * @throws TooManyRequestsHttpException
     */
    public function consume(RateLimiterFactoryInterface $limiter): void
    {
        $limit = $limiter->create($this->requestStack->getCurrentRequest()?->getClientIp())->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }
    }
}
