<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\Cookie;

final class LocaleTest extends FunctionalTestCase
{
    public function testTheVisitorChoosesTheLanguage(): void
    {
        $this->client->request('GET', '/contact');

        $this->client->clickLink('EN');

        self::assertResponseRedirects(self::ORIGIN.'/contact', message: 'Retour à la page quittée');
        $page = $this->client->followRedirect();
        self::assertSame('en', $page->filter('html')->attr('lang'));
        self::assertSelectorTextContains('h1', 'Contact us');
    }

    public function testPricesFollowTheLanguage(): void
    {
        $uri = '/produit/'.$this->factory->product(1290)->getSlug();
        $this->client->request('GET', $uri);
        self::assertSelectorTextContains('[data-price]', "12,90\u{a0}€");

        $this->client->request('GET', '/locale/en');
        $this->client->request('GET', $uri);
        self::assertSelectorTextContains('[data-price]', '€12.90');
    }

    #[DataProvider('invalidLocales')]
    public function testAnUnknownLanguageIsIgnored(string $locale): void
    {
        $this->client->getCookieJar()->set(new Cookie('gg_lang', $locale, domain: self::HOST));

        $page = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame('fr', $page->filter('html')->attr('lang'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidLocales(): iterable
    {
        yield 'langue absente du site' => ['de'];
        yield 'chemin de fichier' => ['../../etc/passwd'];
        yield 'balise' => ['"><script>'];
    }

    #[DataProvider('foreignReferers')]
    public function testChangingTheLanguageNeverLeadsToAnotherSite(string $referer): void
    {
        $this->client->request('GET', '/locale/en', server: ['HTTP_REFERER' => $referer]);

        self::assertResponseRedirects('/');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function foreignReferers(): iterable
    {
        yield 'autre site' => ['https://pirate.example/'];
        yield 'nom qui commence pareil' => ['https://greengoodies.eu.pirate.example/'];
        yield 'nom en identifiant' => ['https://greengoodies.eu@pirate.example/'];
    }
}
