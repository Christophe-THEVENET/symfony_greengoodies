<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class SecurityHeadersTest extends FunctionalTestCase
{
    #[DataProvider('pages')]
    public function testEveryResponseIsProtected(string $uri): void
    {
        $this->visitLikeInProduction();
        $this->client->request('GET', $uri);

        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertResponseHeaderSame('Referrer-Policy', 'strict-origin-when-cross-origin');
        self::assertResponseHeaderSame('Strict-Transport-Security', 'max-age=31536000');
        $policy = $this->policy();
        self::assertSame("'self'", $policy['default-src']);
        self::assertSame("'none'", $policy['frame-ancestors']);
        self::assertStringNotContainsString('unsafe', implode(' ', $policy));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pages(): iterable
    {
        yield 'accueil' => ['/'];
        yield 'page privée' => ['/mon-compte/'];
        yield 'page introuvable' => ['/nulle-part'];
        yield 'API' => ['/api/products'];
        yield 'description de l’API' => ['/api/doc.json'];
    }

    public function testOnlyTheScriptsOfThePageAreAllowed(): void
    {
        $page = $this->client->request('GET', '/');

        $nonces = array_unique($page->filter('script:not([type="application/ld+json"])')->extract(['nonce']));
        self::assertCount(1, $nonces);
        self::assertNotSame('', $nonces[0]);
        self::assertStringContainsString("'nonce-".$nonces[0]."'", $this->policy()['script-src']);

        $this->client->request('GET', '/');
        self::assertStringNotContainsString($nonces[0], $this->policy()['script-src'], 'Une valeur par page');
    }

    public function testStripeIsAllowedOnTheCheckoutPageOnly(): void
    {
        $this->client->request('GET', '/panier');
        self::assertStringNotContainsString('stripe', implode(' ', $this->policy()));

        $this->logIn();
        $this->json('POST', '/panier/ajouter/'.$this->factory->product()->getId(), ['quantity' => 1]);
        $this->client->request('GET', '/checkout');

        self::assertStringContainsString('https://js.stripe.com', $this->policy()['frame-src']);
        self::assertStringContainsString('https://api.stripe.com', $this->policy()['connect-src']);
    }

    /**
     * @return array<string, string> sources autorisées, par directive
     */
    private function policy(): array
    {
        $policy = [];
        foreach (explode('; ', (string) $this->client->getResponse()->headers->get('Content-Security-Policy')) as $directive) {
            [$name, $sources] = explode(' ', $directive, 2);
            $policy[$name] = $sources;
        }

        return $policy;
    }
}
