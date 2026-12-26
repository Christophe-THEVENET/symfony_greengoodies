<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\NewsletterSubscription;
use App\Tests\Support\FunctionalTestCase;

final class NewsletterTest extends FunctionalTestCase
{
    /**
     * Même réponse la seconde fois : le formulaire disait qui était déjà abonné.
     */
    public function testSubscribingTwiceGivesTheSameAnswer(): void
    {
        $first = $this->subscribe('zoe@exemple.fr');
        self::assertResponseStatusCodeSame(201);
        $second = $this->subscribe('zoe@exemple.fr');
        self::assertResponseStatusCodeSame(201);

        self::assertSame($first, $second);
        self::assertSame(1, $this->entityManager()->getRepository(NewsletterSubscription::class)->count());
    }

    public function testAnInvalidAddressIsRefused(): void
    {
        $body = $this->subscribe('pas-une-adresse');

        self::assertResponseStatusCodeSame(422);
        self::assertSame('Entrez une adresse e-mail valide.', $body['detail']);
    }

    public function testSubscriptionsAreLimitedPerVisitor(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->subscribe("visiteur$i@exemple.fr");
        }

        $body = $this->subscribe('encore@exemple.fr');

        self::assertResponseStatusCodeSame(429);
        self::assertResponseHasHeader('Retry-After');
        self::assertSame('Trop de tentatives. Réessayez plus tard.', $body['detail']);
    }

    public function testAnotherSiteCannotSubscribeTheVisitor(): void
    {
        $this->json('POST', '/newsletter/inscription', ['email' => 'zoe@exemple.fr'], self::CROSS_SITE);

        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return array<string, mixed>
     */
    private function subscribe(string $email): array
    {
        return $this->json('POST', '/newsletter/inscription', ['email' => $email]);
    }
}
