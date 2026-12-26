<?php

declare(strict_types=1);

namespace App\Tests\Unit\Money;

use App\Money\Cents;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class CentsTest extends TestCase
{
    // 1,15 × 100 et 19,99 × 100 ne tombent pas juste en virgule flottante
    #[TestWith(['1.15', 115])]
    #[TestWith(['19.99', 1999])]
    #[TestWith([4.35, 435])]
    #[TestWith(['0.00', 0])]
    public function testEurosBecomeCents(string|float $euros, int $cents): void
    {
        self::assertSame($cents, Cents::fromEuros($euros));
    }

    public function testNoCentIsLostOnTheWayToTheDatabaseAndBack(): void
    {
        $changed = array_filter(range(0, 100_000), static fn (int $cents): bool => $cents !== Cents::fromEuros(Cents::toEuros($cents)));

        self::assertSame([], $changed);
    }
}
