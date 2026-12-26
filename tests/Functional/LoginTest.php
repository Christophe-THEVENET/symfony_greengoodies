<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\Factory;
use App\Tests\Support\FunctionalTestCase;

final class LoginTest extends FunctionalTestCase
{
    public function testAMemberLogsIn(): void
    {
        $member = $this->factory->user();

        $this->attempt($member->getEmail());

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('header', 'Alice');
    }

    public function testTheCartOfTheVisitorFollowsTheMember(): void
    {
        $member = $this->factory->user();
        $this->json('POST', '/panier/ajouter/'.$this->factory->product()->getId(), ['quantity' => 3]);

        $this->attempt($member->getEmail());

        self::assertSame('3', $this->client->request('GET', '/panier')->filter('[data-cart-badge]')->text());
    }

    /**
     * Le message ne dit pas si c'est l'adresse ou le mot de passe qui est faux.
     */
    public function testAFailureDoesNotTellWhichPartIsWrong(): void
    {
        $member = $this->factory->user();
        $messages = [];
        foreach ([$member->getEmail(), 'inconnu@exemple.fr'] as $email) {
            $this->attempt($email, 'mauvais');
            self::assertResponseRedirects('/connexion');
            $messages[] = $this->client->followRedirect()->filter('[role=alert]')->text();
        }

        self::assertSame($messages[0], $messages[1]);
        self::assertSame('Identifiants invalides.', $messages[0]);
    }

    public function testAttemptsAreLimitedPerVisitor(): void
    {
        $member = $this->factory->user();
        for ($i = 0; $i < 5; ++$i) {
            $this->attempt("visiteur$i@exemple.fr", 'mauvais');
        }

        $this->attempt($member->getEmail());

        $this->client->followRedirect();
        self::assertSelectorTextContains('[role=alert]', 'veuillez réessayer dans');
    }

    /**
     * Trente machines à la fois pouvaient essayer trente mots de passe sur le même compte.
     */
    public function testAttemptsAreLimitedPerAccountWhateverTheIpAddress(): void
    {
        $member = $this->factory->user();
        for ($i = 0; $i < 30; ++$i) {
            $this->client->setServerParameter('REMOTE_ADDR', "10.77.0.$i");
            // Changer la casse ne donne pas droit à d'autres essais
            $this->attempt(0 === $i % 2 ? $member->getEmail() : ucfirst($member->getEmail()), 'mauvais');
        }

        $this->client->setServerParameter('REMOTE_ADDR', '10.77.1.1');
        $this->attempt($member->getEmail());

        $this->client->followRedirect();
        self::assertSelectorTextContains('[role=alert]', 'veuillez réessayer dans');
    }

    public function testRememberMeKeepsTheMemberLoggedIn(): void
    {
        $member = $this->factory->user();

        $this->attempt($member->getEmail());
        self::assertNull($this->client->getCookieJar()->get('REMEMBERME'), 'Seulement si la case est cochée');

        $this->client->restart();
        $this->attempt($member->getEmail(), extra: ['_remember_me' => 'on']);
        $cookie = $this->client->getCookieJar()->get('REMEMBERME');
        self::assertNotNull($cookie);
        self::assertTrue($cookie->isHttpOnly());
        self::assertTrue($cookie->isSecure());

        // Navigateur fermé puis rouvert : la session a disparu
        $this->client->getCookieJar()->expire('MOCKSESSID');
        $this->client->request('GET', '/mon-compte/');
        self::assertResponseIsSuccessful();
    }

    public function testAnotherSiteCannotLogTheVisitorIn(): void
    {
        $member = $this->factory->user();

        $this->client->request('POST', '/connexion', [
            '_username' => $member->getEmail(),
            '_password' => Factory::PASSWORD,
            '_csrf_token' => 'csrf-token',
        ], server: self::CROSS_SITE);

        $this->client->request('GET', '/mon-compte/');
        self::assertResponseRedirects('/connexion');
    }

    public function testLoggingOutNeedsTheFormOfTheSite(): void
    {
        $this->logIn();

        // Une image ou un lien sur un autre site
        $this->client->request('GET', '/deconnexion', server: self::CROSS_SITE);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/mon-compte/');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Se déconnecter');
        self::assertResponseRedirects('/');
        $this->client->request('GET', '/mon-compte/');
        self::assertResponseRedirects('/connexion');
    }

    /**
     * Après la connexion, le visiteur arrive sur la page privée qu'il demandait.
     */
    public function testTheMemberReturnsToTheRequestedPage(): void
    {
        $member = $this->factory->user();
        $this->client->request('GET', '/mon-compte/?onglet=commandes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-toasts-target=toast]', 'Connectez-vous pour continuer.');

        $this->attempt($member->getEmail());

        self::assertResponseRedirects(self::ORIGIN.'/mon-compte/?onglet=commandes');
    }

    /**
     * @param array<string, string> $extra
     */
    private function attempt(string $email, string $password = Factory::PASSWORD, array $extra = []): void
    {
        $this->client->request('POST', '/connexion', $extra + [
            '_username' => $email,
            '_password' => $password,
            '_csrf_token' => 'csrf-token',
        ]);
    }
}
