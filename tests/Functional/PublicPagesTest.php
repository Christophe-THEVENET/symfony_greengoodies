<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

final class PublicPagesTest extends FunctionalTestCase
{
    /**
     * Structure attendue par les lecteurs d'écran et les moteurs de recherche.
     */
    #[DataProvider('pages')]
    public function testEveryPageIsWellFormed(string $uri, bool $isIndexed): void
    {
        $this->factory->product(name: 'Savon Bio');
        $uri = str_replace('{slug}', $this->factory->product(name: 'Gourde')->getSlug(), $uri);

        $page = $this->client->request('GET', $uri);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('h1'), 'Un seul titre principal');
        self::assertHeadingsDoNotSkipALevel($page);
        self::assertCount(1, $page->filter('main'));
        self::assertSame('fr', $page->filter('html')->attr('lang'));
        self::assertSame(self::ORIGIN.$uri, $page->filter('link[rel=canonical]')->attr('href'));
        self::assertSame($page->filter('title')->text(), $page->filter('meta[property="og:title"]')->attr('content'));
        self::assertGreaterThan(50, mb_strlen((string) $page->filter('meta[name=description]')->attr('content')));
        self::assertSame($isIndexed ? 'index, follow' : 'noindex', $page->filter('meta[name=robots]')->attr('content'));
        self::assertCount(0, $page->filter('img:not([alt]), img:not([width]), img:not([height])'), 'Images décrites et dimensionnées');
        // Interdits par l'en-tête Content-Security-Policy
        self::assertCount(0, $page->filter('[style], [onclick], [onsubmit], style'), 'Ni style ni script dans la page');
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function pages(): iterable
    {
        yield 'accueil' => ['/', true];
        yield 'produit' => ['/produit/{slug}', true];
        yield 'contact' => ['/contact', true];
        yield 'mentions légales' => ['/mentions-legales', true];
        yield 'conditions de vente' => ['/conditions-generales-de-vente', true];
        yield 'confidentialité' => ['/confidentialite', true];
        yield 'panier' => ['/panier', false];
        yield 'connexion' => ['/connexion', false];
        yield 'inscription' => ['/inscription', false];
    }

    public function testTitlesAndDescriptionsAreUnique(): void
    {
        $titles = $descriptions = [];
        foreach (['/', '/contact', '/mentions-legales', '/conditions-generales-de-vente', '/confidentialite', '/produit/'.$this->factory->product()->getSlug()] as $uri) {
            $page = $this->client->request('GET', $uri);
            $titles[] = $page->filter('title')->text();
            $descriptions[] = $page->filter('meta[name=description]')->attr('content');
        }

        self::assertSame($titles, array_unique($titles));
        self::assertSame($descriptions, array_unique($descriptions));
    }

    public function testAVisitorWhoOnlyReadsHasNoCookie(): void
    {
        $this->client->request('GET', '/');
        $this->client->request('GET', '/contact');

        self::assertSame([], $this->client->getCookieJar()->all());
    }

    public function testAProductIsDescribedToSearchEngines(): void
    {
        $product = $this->factory->product(1290);

        $page = $this->client->request('GET', '/produit/'.$product->getSlug());

        $data = json_decode($page->filter('script[type="application/ld+json"]')->text(), true);
        self::assertSame('Product', $data['@type']);
        self::assertSame($product->getName(), $data['name']);
        self::assertSame(12.9, $data['offers']['price']);
        // Les avis de la maquette sont fictifs : ils ne sont pas annoncés aux moteurs
        self::assertArrayNotHasKey('aggregateRating', $data);
    }

    public function testSearchEnginesFindTheirFiles(): void
    {
        $slug = $this->factory->product()->getSlug();

        $this->client->request('GET', '/robots.txt');
        self::assertStringContainsString('Sitemap: '.self::ORIGIN.'/sitemap.xml', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/sitemap.xml');
        self::assertStringStartsWith('text/xml', (string) $this->client->getResponse()->headers->get('Content-Type'));
        self::assertStringContainsString('<loc>'.self::ORIGIN.'/produit/'.$slug.'</loc>', (string) $this->client->getResponse()->getContent());
    }

    public function testAnUnknownPageIsExplainedInTheLanguageOfTheVisitor(): void
    {
        $this->visitLikeInProduction();
        $this->client->request('GET', '/nulle-part');
        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Page introuvable');

        $this->client->request('GET', '/locale/en');
        $this->client->request('GET', '/nulle-part');
        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Page not found');
    }

    public function testTheHealthCheckAnswers(): void
    {
        $this->client->request('GET', '/_sante');

        self::assertResponseIsSuccessful();
        self::assertSame('OK', $this->client->getResponse()->getContent());
    }

    private static function assertHeadingsDoNotSkipALevel(Crawler $page): void
    {
        $previous = 0;
        foreach ($page->filter('h1, h2, h3, h4, h5, h6') as $heading) {
            $level = (int) $heading->nodeName[1];
            self::assertLessThanOrEqual($previous + 1, $level, \sprintf('« %s » saute un niveau de titre', trim($heading->textContent)));
            $previous = $level;
        }
    }
}
