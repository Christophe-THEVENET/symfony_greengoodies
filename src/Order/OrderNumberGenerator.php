<?php

declare(strict_types=1);

namespace App\Order;

use App\Repository\OrderRepository;
use Psr\Clock\ClockInterface;

/**
 * Numéros de commande : une suite par année, sans trou ni doublon (CMD-2026-000123).
 */
final readonly class OrderNumberGenerator
{
    public function __construct(
        private OrderRepository $orders,
        private ClockInterface $clock,
    ) {
    }

    public function next(): string
    {
        $prefix = \sprintf('CMD-%s-', $this->clock->now()->format('Y'));
        $last = $this->orders->findLastNumber($prefix);
        $sequence = null === $last ? 0 : (int) substr($last, \strlen($prefix));

        return \sprintf('%s%06d', $prefix, $sequence + 1);
    }
}
