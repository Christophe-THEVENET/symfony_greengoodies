<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Order;
use App\Entity\Product;
use App\Payment\PaymentStatus;
use App\Tests\Support\FakePaymentGateway;
use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class CheckoutTest extends FunctionalTestCase
{
    protected function tearDown(): void
    {
        FakePaymentGateway::$isDown = false;
        parent::tearDown();
    }

    public function testAMemberPaysAndGetsAnInvoice(): void
    {
        $member = $this->logIn();
        $this->addToCart($this->factory->product(3000), 2);

        $page = $this->client->request('GET', '/checkout');
        self::assertResponseIsSuccessful();
        // 60 € d'articles : port offert, remise de 6 €
        self::assertStringContainsString("54,00\u{a0}€", $page->filter('[data-payment-target=submit]')->text());

        $payment = $this->startPayment();
        self::assertSame(5400, $this->gateway()->find($payment)->amountCents);

        $this->client->request('GET', '/checkout/confirmation?payment_intent='.$payment);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'CMD-'.date('Y').'-000001');

        $order = $this->lastOrder();
        self::assertTrue($order->isPaid());
        self::assertSame(5400, $order->getTotalCents());
        self::assertSame($member->getDefaultAddress()?->getLine1(), $order->getShippingLine1());

        $this->client->request('GET', '/mon-compte/commande/'.$order->getId().'/facture');
        self::assertResponseHeaderSame('Content-Type', 'application/pdf');
        self::assertStringStartsWith('%PDF-', (string) $this->client->getResponse()->getContent());

        self::assertSame('0', $this->client->request('GET', '/panier')->filter('[data-cart-badge]')->text(), 'Le panier est vide après l’achat');
    }

    /**
     * On payait un petit panier, on le remplissait, puis on ouvrait la page de confirmation : 1 001 € pour 5,80 €.
     */
    public function testACartFilledAfterThePaymentIsNotValidated(): void
    {
        $this->logIn();
        $this->addToCart($this->factory->product(100));
        $payment = $this->startPayment();
        $this->addToCart($this->factory->product(100000));

        $this->client->request('GET', '/checkout/confirmation?payment_intent='.$payment);

        self::assertSelectorTextContains('h1', 'Paiement non abouti');
        self::assertFalse($this->lastOrder()->isPaid());
    }

    /**
     * Même garde quand le contenu est identique au départ et à l'arrivée, mais que le prix a changé entre-temps.
     */
    public function testAPaymentOfAnotherAmountIsNotValidated(): void
    {
        $this->logIn();
        $product = $this->factory->product(1000);
        $this->addToCart($product);
        $payment = $this->startPayment();
        $this->entityManager()->getConnection()->update('product', ['price' => 500.0], ['id' => $product->getId()]);

        $this->client->request('GET', '/checkout/confirmation?payment_intent='.$payment);

        self::assertSelectorTextContains('h1', 'Paiement non abouti');
    }

    public function testReloadingTheConfirmationDoesNotCreateASecondOrder(): void
    {
        $this->logIn();
        $this->addToCart($this->factory->product());
        $uri = '/checkout/confirmation?payment_intent='.$this->startPayment();

        $first = $this->client->request('GET', $uri)->filter('main')->text();
        $second = $this->client->request('GET', $uri)->filter('main')->text();

        self::assertSame($first, $second);
        self::assertSame(1, $this->entityManager()->getRepository(Order::class)->count());
    }

    public function testOrderNumbersFollowEachOther(): void
    {
        $this->factory->paidOrder($this->factory->user(), \sprintf('CMD-%s-000041', date('Y')));
        $this->logIn();
        $this->addToCart($this->factory->product());

        $this->client->request('GET', '/checkout/confirmation?payment_intent='.$this->startPayment());

        self::assertSelectorTextContains('main', \sprintf('CMD-%s-000042', date('Y')));
    }

    #[DataProvider('statuses')]
    public function testOnlyAnAcceptedPaymentValidatesTheOrder(PaymentStatus $status, bool $isPaid): void
    {
        $this->logIn();
        $this->addToCart($this->factory->product());
        $payment = $this->startPayment();
        $this->gateway()->settle($payment, $status);

        $this->client->request('GET', '/checkout/confirmation?payment_intent='.$payment);

        self::assertResponseIsSuccessful();
        self::assertSame($isPaid, $this->lastOrder()->isPaid());
    }

    /**
     * @return iterable<string, array{PaymentStatus, bool}>
     */
    public static function statuses(): iterable
    {
        yield 'carte acceptée' => [PaymentStatus::Succeeded, true];
        yield 'PayPal ou Klarna, argent en route' => [PaymentStatus::Processing, true];
        yield 'abandonné ou refusé' => [PaymentStatus::Incomplete, false];
    }

    public function testThePaymentOfAnotherMemberIsRefused(): void
    {
        $this->logIn();
        $this->addToCart($this->factory->product());
        $payment = $this->startPayment();

        $this->client = $this->newVisitor();
        $this->logIn();
        $this->client->request('GET', '/checkout/confirmation?payment_intent='.$payment);

        self::assertResponseStatusCodeSame(403);
    }

    public function testAnEmptyCartCannotBePaid(): void
    {
        $this->logIn();

        $this->client->request('GET', '/checkout');
        self::assertResponseRedirects('/panier');

        $body = $this->json('POST', '/checkout/intent');
        self::assertResponseStatusCodeSame(409);
        self::assertSame('Votre panier est vide.', $body['detail']);
    }

    public function testAnAddressIsAskedBeforeThePayment(): void
    {
        $this->logIn($this->factory->user());
        $this->addToCart($this->factory->product());

        $this->json('POST', '/checkout/intent');
        self::assertResponseStatusCodeSame(409);

        $this->client->request('GET', '/checkout');
        self::assertResponseRedirects('/mon-compte/?onglet=adresses&retour=paiement');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-toasts-target=toast]', 'Ajoutez une adresse de livraison');

        $this->client->submitForm("Ajouter l'adresse", [
            'address[label]' => 'Maison',
            'address[line1]' => '12 rue des Lilas',
            'address[postalCode]' => '69001',
            'address[city]' => 'Lyon',
        ]);
        self::assertResponseRedirects('/checkout', message: 'Retour au paiement une fois l’adresse saisie');
    }

    public function testAnotherSiteCannotStartAPayment(): void
    {
        $this->logIn();
        $this->addToCart($this->factory->product());

        $this->json('POST', '/checkout/intent', server: self::CROSS_SITE);

        self::assertResponseStatusCodeSame(403);
    }

    public function testAnOutageOfThePaymentProviderIsExplained(): void
    {
        $this->logIn();
        $this->addToCart($this->factory->product());
        FakePaymentGateway::$isDown = true;

        $body = $this->json('POST', '/checkout/intent');
        self::assertResponseStatusCodeSame(502);
        self::assertStringStartsWith('Le paiement n\'a pas pu être préparé', $body['detail']);

        $this->client->request('GET', '/checkout/confirmation?payment_intent=pi_1');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Paiement non abouti');
    }

    private function addToCart(Product $product, int $quantity = 1): void
    {
        $this->json('POST', '/panier/ajouter/'.$product->getId(), ['quantity' => $quantity]);
        self::assertResponseIsSuccessful();
    }

    /**
     * Prépare le paiement comme la page le fait, et rend son numéro.
     */
    private function startPayment(): string
    {
        $secret = $this->json('POST', '/checkout/intent')['clientSecret'];
        self::assertResponseIsSuccessful();

        return strstr($secret, '_secret', true) ?: '';
    }

    private function gateway(): FakePaymentGateway
    {
        return static::getContainer()->get(FakePaymentGateway::class);
    }

    private function lastOrder(): Order
    {
        $this->entityManager()->clear();
        $order = $this->entityManager()->getRepository(Order::class)->findOneBy([], ['id' => 'DESC']);
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }
}
