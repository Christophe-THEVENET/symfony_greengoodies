<?php

declare(strict_types=1);

namespace App\Tests\Browser;

use App\Tests\Support\BrowserTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Toutes les pages, sur un ordinateur et sur le plus petit téléphone : accessibles (axe, WCAG 2.2 AA), sans défilement
 * horizontal, sans erreur dans la console (script en panne, élément refusé par la politique de sécurité).
 */
#[SkipDatabaseRollback]
final class EveryPageTest extends BrowserTestCase
{
    private const array VISITOR_PAGES = [
        '/', '/produit/savon-bio', '/panier', '/contact', '/connexion', '/inscription',
        '/mot-de-passe-oublie', '/mot-de-passe-oublie?envoye=1',
        '/mentions-legales', '/conditions-generales-de-vente', '/confidentialite', '/checkout/confirmation?payment_intent=inconnu',
    ];
    private const array MEMBER_PAGES = [
        '/panier', '/checkout', '/mon-compte/', '/mon-compte/?onglet=commandes', '/mon-compte/?onglet=adresses',
        '/mon-compte/?onglet=profil', '/checkout/confirmation?payment_intent=inconnu',
    ];

    #[TestWith([1280])]
    #[TestWith([320])]
    public function testPagesOfAVisitor(int $width): void
    {
        $this->resizeTo($width);

        self::assertSame([], $this->defectsOf([...self::VISITOR_PAGES, $this->passwordResetLink()]));
    }

    #[TestWith([1280])]
    #[TestWith([320])]
    public function testPagesOfAMember(int $width): void
    {
        $this->resizeTo($width);
        $this->blockStripe();
        $this->visit('/connexion');
        $this->logIn();
        $this->assertPath('/');
        $this->press('Ajouter au panier : Savon Bio');
        $this->assertSee('ajouté');

        self::assertSame([], $this->defectsOf(self::MEMBER_PAGES));
    }

    /**
     * @param list<string> $paths
     *
     * @return array<string, list<string>> défauts, par page
     */
    private function defectsOf(array $paths): array
    {
        $defects = [];
        foreach ($paths as $path) {
            $this->visit($path);
            $overflow = $this->browser->executeScript('return document.documentElement.scrollWidth - document.documentElement.clientWidth');
            $defects[$path] = [
                ...($overflow > 0 ? ["défile de $overflow px sur le côté"] : []),
                ...$this->accessibilityDefects(),
                ...$this->consoleErrors(),
            ];
        }

        return array_filter($defects);
    }

    /**
     * @return list<string>
     */
    private function accessibilityDefects(): array
    {
        $this->browser->executeScript((string) file_get_contents(\dirname(__DIR__, 2).'/node_modules/axe-core/axe.min.js'));

        return $this->browser->executeAsyncScript(<<<'JS'
            const done = arguments[arguments.length - 1];
            axe.run({ resultTypes: ['violations'] }).then(({ violations }) => done(
                violations.flatMap(({ id, nodes }) => nodes.map(({ target }) => `${id} : ${target.join(' ')}`)),
            ));
            JS);
    }

    /**
     * @return list<string>
     */
    private function consoleErrors(): array
    {
        $errors = array_filter(
            $this->browser->getWebDriver()->manage()->getLog('browser'),
            static fn (array $entry): bool => 'SEVERE' === $entry['level'] && !str_contains($entry['message'], 'js.stripe.com'),
        );

        return array_column($errors, 'message');
    }
}
