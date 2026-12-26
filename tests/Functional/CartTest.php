<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class CartTest extends FunctionalTestCase
{
    public function testAVisitorFillsTheCart(): void
    {
        $soap = $this->factory->product(1000);
        $bottle = $this->factory->product(2550);

        $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 2]);
        self::assertResponseIsSuccessful();
        $body = $this->json('POST', '/panier/ajouter/'.$bottle->getId(), ['quantity' => 1]);

        self::assertSame(3, $body['cart']['count']);
        // 45,50 € d'articles : port payant (moins de 49 €), 10 % de remise
        self::assertSame(4550, $body['cart']['subtotalCents']);
        self::assertSame(490, $body['cart']['shippingCents']);
        self::assertSame(455, $body['cart']['discountCents']);
        self::assertSame(4585, $body['cart']['totalCents']);
    }

    public function testAddingAProductTwiceUpdatesTheTotal(): void
    {
        $soap = $this->factory->product(1000);

        $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 1]);
        $body = $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 2]);

        self::assertSame(3, $body['cart']['count']);
        self::assertSame(3000, $body['cart']['subtotalCents']);
    }

    public function testQuantityChangesAndRemovals(): void
    {
        $soap = $this->factory->product(1000);
        $bottle = $this->factory->product(3000);
        $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 1]);
        $this->json('POST', '/panier/ajouter/'.$bottle->getId(), ['quantity' => 1]);

        $body = $this->json('PUT', '/panier/modifier/'.$soap->getId(), ['quantity' => 4]);
        self::assertSame(7000, $body['cart']['subtotalCents']);
        self::assertSame(0, $body['cart']['shippingCents'], 'Port offert dès 49 €');

        $body = $this->json('DELETE', '/panier/retirer/'.$bottle->getId());
        self::assertSame(4, $body['cart']['count']);

        $body = $this->json('POST', '/panier/vider');
        self::assertSame(0, $body['cart']['count']);
        self::assertSame(0, $body['cart']['totalCents']);
    }

    /**
     * Une quantité négative faisait baisser le total : un article à 100 € se commandait pour 13,90 €.
     */
    #[DataProvider('invalidQuantities')]
    public function testAnInvalidQuantityIsRefusedAndChangesNothing(mixed $quantity): void
    {
        $soap = $this->factory->product(1000);
        $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 1]);

        foreach ([['POST', '/panier/ajouter/'], ['PUT', '/panier/modifier/']] as [$method, $uri]) {
            $body = $this->json($method, $uri.$soap->getId(), ['quantity' => $quantity]);

            self::assertResponseStatusCodeSame(422, $method);
            self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
            self::assertSame(422, $body['status']);
            self::assertNotEmpty($body['detail']);
        }

        self::assertSame('1', $this->client->request('GET', '/panier')->filter('[data-cart-badge]')->text());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidQuantities(): iterable
    {
        yield 'négative' => [-3];
        yield 'nulle' => [0];
        yield 'trop grande' => [100];
        yield 'démesurée' => [\PHP_INT_MAX];
        yield 'texte' => ['abc'];
        yield 'tableau' => [[1]];
        yield 'décimale' => [1.5];
    }

    public function testTheTotalQuantityOfAProductIsCapped(): void
    {
        $soap = $this->factory->product(1000);

        $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 99]);
        $body = $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 99]);

        self::assertSame(99, $body['cart']['count']);
    }

    public function testAnUnknownProductIsNotFound(): void
    {
        $this->json('POST', '/panier/ajouter/999999', ['quantity' => 1]);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    public function testMalformedJsonIsABadRequest(): void
    {
        $soap = $this->factory->product();
        $this->client->request('POST', '/panier/ajouter/'.$soap->getId(), server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ORIGIN' => self::ORIGIN, 'HTTP_X_CSRF_TOKEN' => 'csrf-token',
        ], content: '{"quantity": 1');

        self::assertResponseStatusCodeSame(400);
    }

    #[DataProvider('mutations')]
    public function testAnotherSiteCannotChangeTheCart(string $method, string $uri): void
    {
        $uri = str_replace('{id}', (string) $this->factory->product()->getId(), $uri);

        $this->json($method, $uri, ['quantity' => 1], self::CROSS_SITE);

        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function mutations(): iterable
    {
        yield 'ajouter' => ['POST', '/panier/ajouter/{id}'];
        yield 'modifier' => ['PUT', '/panier/modifier/{id}'];
        yield 'retirer' => ['DELETE', '/panier/retirer/{id}'];
        yield 'vider' => ['POST', '/panier/vider'];
    }

    public function testTheCartOfAMemberFollowsThemOnAnotherDevice(): void
    {
        $member = $this->logIn();
        $soap = $this->factory->product(1000);
        $this->json('POST', '/panier/ajouter/'.$soap->getId(), ['quantity' => 2]);

        $this->client = $this->newVisitor();
        $this->client->loginUser($member);

        self::assertSame('2', $this->client->request('GET', '/panier')->filter('[data-cart-badge]')->text());
    }
}
