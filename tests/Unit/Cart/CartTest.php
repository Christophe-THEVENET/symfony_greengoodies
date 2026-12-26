<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cart;

use App\Cart\Cart;
use App\Cart\CartLine;
use App\Entity\Product;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class CartTest extends TestCase
{
    #[TestWith([4899, 490, 1], 'un centime sous le seuil')]
    #[TestWith([4900, 0, 0], 'au seuil')]
    #[TestWith([12000, 0, 0], 'au-dessus')]
    public function testShippingIsOfferedFromFortyNineEuros(int $priceCents, int $shippingCents, int $missingCents): void
    {
        $cart = new Cart();
        $cart->add(self::product(1, $priceCents), 1);

        self::assertSame($shippingCents, $cart->shippingCents());
        self::assertSame($missingCents, $cart->missingForFreeShippingCents());
    }

    #[TestWith([1004, 100])]
    #[TestWith([1005, 101])]
    #[TestWith([1295, 130])]
    #[TestWith([1, 0])]
    public function testTheDiscountIsRoundedToTheNearestCent(int $priceCents, int $discountCents): void
    {
        $cart = new Cart();
        $cart->add(self::product(1, $priceCents), 1);

        self::assertSame($discountCents, $cart->discountCents());
        self::assertSame($priceCents + 490 - $discountCents, $cart->totalCents());
    }

    public function testEachProductHasOneLine(): void
    {
        $cart = new Cart();
        $cart->add(self::product(1, 1000), 2);
        $cart->add(self::product(2, 250), 1);
        $cart->add(self::product(1, 1000), 3);

        self::assertSame([5000, 250], array_map(static fn (CartLine $line): int => $line->totalCents(), $cart->lines()));
        self::assertSame(6, $cart->count());
        self::assertSame(5250, $cart->subtotalCents());
    }

    public function testQuantitiesStayWithinLimits(): void
    {
        $cart = new Cart();
        $cart->add(self::product(1), 98);
        $cart->add(self::product(1), 5);
        self::assertSame(CartLine::MAX_QUANTITY, $cart->count());

        // Un produit absent du panier n'y entre pas par un changement de quantité
        $cart->changeQuantity(2, 4);
        self::assertSame(CartLine::MAX_QUANTITY, $cart->count());

        $this->expectException(\InvalidArgumentException::class);
        $cart->changeQuantity(1, 0);
    }

    public function testAnEmptyCartCostsNothing(): void
    {
        $cart = new Cart();
        $cart->add(self::product(1), 1);
        $cart->remove(1);

        self::assertTrue($cart->isEmpty());
        self::assertSame(0, $cart->totalCents());
    }

    private static function product(int $id, int $priceCents = 1000): Product
    {
        $product = new Product('Savon', 'Savon doux', 'Un savon doux.', $priceCents, 'savon.png');
        new \ReflectionProperty(Product::class, 'id')->setValue($product, $id);

        return $product;
    }
}
