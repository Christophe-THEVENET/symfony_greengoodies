<?php

declare(strict_types=1);

namespace App\Tests\Browser;

use App\Tests\Support\BrowserTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;

/**
 * De la boutique à la commande payée. Stripe est remplacé par un faux, dans le navigateur (son script) comme sur le
 * serveur (FakePaymentGateway) : aucun test ne sort de la machine.
 */
#[SkipDatabaseRollback]
final class PurchaseJourneyTest extends BrowserTestCase
{
    /** Le vrai script de Stripe fait de même : il renvoie le visiteur vers le site, avec le numéro du paiement. */
    private const string FAKE_STRIPE = <<<'JS'
        window.Stripe = () => ({
            elements: ({ clientSecret }) => ({
                create: () => ({ mount: (frame) => { frame.textContent = 'Cadre de la carte'; } }),
                clientSecret,
            }),
            confirmPayment: async ({ elements, confirmParams }) => {
                const paymentId = elements.clientSecret.split('_secret')[0];
                window.location.assign(`${confirmParams.return_url}?payment_intent=${paymentId}`);

                return new Promise(() => {});
            },
        });
        JS;

    public function testAMemberFillsACartAndPays(): void
    {
        $this->replaceStripe();

        $this->visit('/');
        $this->press('Ajouter au panier : Savon Bio');
        $this->assertSee('ajouté');
        $this->visit('/produit/savon-bio');
        $this->press('Augmenter la quantité');
        $this->press('Ajouter au panier');
        $this->waitUntil(fn (): bool => '3' === $this->cartBadge(), 'Trois articles attendus dans l’en-tête');

        // Panier gardé après la connexion
        $this->press('Panier 3');
        $this->assertPath('/panier');
        $this->press('Passer la commande');
        $this->assertPath('/connexion');
        $this->logIn();

        $this->assertPath('/checkout');
        $this->assertSee('Cadre de la carte');
        $this->assertSee('12 rue des Lilas');
        $total = (string) $this->browser->executeScript('return document.querySelector("[data-cart-target=total]").textContent');
        $this->press('Payer '.$total);

        $this->assertPath('/checkout/confirmation');
        $this->assertSee('Merci pour votre commande !');
        self::assertSame('', $this->cartBadge(), 'Le panier est vidé');

        $this->press('Voir mes commandes');
        $this->assertSee('CMD-'.date('Y').'-000001');
    }

    public function testTheCartFollowsEachChangeWithoutReloading(): void
    {
        $this->visit('/produit/savon-bio');
        $unitPrice = (string) $this->browser->executeScript('return document.querySelector("[data-price]").textContent');
        $this->press('Ajouter au panier');
        $this->waitUntil(fn (): bool => '1' === $this->cartBadge(), 'Un article attendu dans l’en-tête');

        $this->visit('/panier');
        self::assertSame($unitPrice, $this->linePrice());
        $this->press('Augmenter la quantité');
        $this->waitUntil(fn (): bool => '2' === $this->cartBadge() && $unitPrice !== $this->linePrice(), 'Montants à jour attendus');

        $this->press('Retirer du panier : Savon Bio');
        $this->assertSee('Votre panier est vide.');
        $this->visit('/panier');
        $this->assertSee('Votre panier est vide.');
    }

    private function replaceStripe(): void
    {
        $this->blockStripe();
        $this->devTools()->execute('Page.addScriptToEvaluateOnNewDocument', ['source' => self::FAKE_STRIPE]);
    }

    /** Vide quand la pastille est masquée. */
    private function cartBadge(): string
    {
        return (string) $this->browser->executeScript('const badge = document.querySelector("[data-cart-badge]"); return badge.hidden ? "" : badge.textContent');
    }

    private function linePrice(): string
    {
        return (string) $this->browser->executeScript('return document.querySelector("[data-cart-line-price]").textContent');
    }
}
