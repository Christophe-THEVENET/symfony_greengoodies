<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Personne ne lit ni ne modifie les données d'un autre : chaque page privée est essayée sans compte, puis avec le
 * compte d'un autre membre.
 */
final class AccessControlTest extends FunctionalTestCase
{
    /**
     * Même réponse que la ressource existe ou non : la différence disait quels numéros de commande existent.
     */
    #[DataProvider('privatePages')]
    public function testAnAnonymousVisitorIsSentToTheLoginPage(string $method, string $uri): void
    {
        $this->client->request($method, $uri);

        self::assertResponseRedirects('/connexion');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function privatePages(): iterable
    {
        yield 'compte' => ['GET', '/mon-compte/'];
        yield 'mes données' => ['GET', '/mon-compte/mes-donnees'];
        yield 'supprimer le compte' => ['POST', '/mon-compte/supprimer'];
        yield 'accès API' => ['POST', '/mon-compte/acces-api'];
        yield 'modifier une adresse' => ['GET', '/mon-compte/adresse/999999/modifier'];
        yield 'supprimer une adresse' => ['POST', '/mon-compte/adresse/999999/supprimer'];
        yield 'adresse par défaut' => ['POST', '/mon-compte/adresse/999999/defaut'];
        yield 'facture' => ['GET', '/mon-compte/commande/999999/facture'];
        yield 'paiement' => ['GET', '/checkout'];
        yield 'retour de paiement' => ['GET', '/checkout/confirmation?payment_intent=pi_1'];
    }

    /**
     * Un script attend du JSON : une redirection vers la page de connexion lui ferait lire du HTML.
     */
    public function testAScriptIsToldToLogIn(): void
    {
        $body = $this->json('POST', '/checkout/intent');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertSame('Connectez-vous pour continuer.', $body['detail']);
    }

    public function testTheApiAnswers401WithoutAToken(): void
    {
        $this->client->request('GET', '/api/products');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
    }

    #[DataProvider('addressActions')]
    public function testAnotherMemberCannotTouchAnAddress(string $method, string $action): void
    {
        $address = $this->factory->address($this->factory->user());
        $this->logIn();

        $this->client->request($method, '/mon-compte/adresse/'.$address->getId().'/'.$action);

        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function addressActions(): iterable
    {
        yield 'voir' => ['GET', 'modifier'];
        yield 'modifier' => ['POST', 'modifier'];
        yield 'supprimer' => ['POST', 'supprimer'];
        yield 'par défaut' => ['POST', 'defaut'];
    }

    public function testAnotherMemberCannotReadAnInvoice(): void
    {
        $order = $this->factory->paidOrder($this->factory->user());
        $this->logIn();

        $this->client->request('GET', '/mon-compte/commande/'.$order->getId().'/facture');

        self::assertResponseStatusCodeSame(403);
    }
}
