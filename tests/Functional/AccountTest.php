<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Address;
use App\Entity\NewsletterSubscription;
use App\Entity\Order;
use App\Entity\User;
use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AccountTest extends FunctionalTestCase
{
    #[DataProvider('tabs')]
    public function testEveryTabOpens(string $tab, string $expected): void
    {
        $this->factory->paidOrder($this->logIn(), 'CMD-2020-000007');

        $page = $this->client->request('GET', '/mon-compte/?onglet='.$tab);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('h1'));
        self::assertSelectorTextContains('main', $expected);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function tabs(): iterable
    {
        yield 'aperçu' => ['apercu', '#CMD-2020-000007'];
        yield 'commandes' => ['commandes', '#CMD-2020-000007'];
        yield 'adresses' => ['adresses', '12 rue des Lilas'];
        yield 'profil' => ['profil', 'Zone dangereuse'];
        yield 'inconnu' => ['../../etc/passwd', 'Commandes récentes'];
    }

    public function testAMemberChangesTheirName(): void
    {
        $this->logIn();
        $this->client->request('GET', '/mon-compte/?onglet=profil');

        $this->client->submitForm('Enregistrer', ['profile[firstname]' => 'Anaïs', 'profile[lastname]' => 'Petit']);

        self::assertResponseStatusCodeSame(303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Bonjour, Anaïs');
        self::assertSelectorTextContains('[data-toasts-target=toast]', 'Profil mis à jour');
    }

    public function testAnEmptyNameIsRefusedWithAnExplanation(): void
    {
        $this->logIn();
        $this->client->request('GET', '/mon-compte/?onglet=profil');

        $page = $this->client->submitForm('Enregistrer', ['profile[firstname]' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('true', $page->filter('#profile_firstname')->attr('aria-invalid'));
        self::assertSelectorTextContains('#profile_firstname_error1', 'Le prénom ne peut pas être vide.');
    }

    /**
     * Le nom d'un membre n'est jamais lu comme du code.
     */
    public function testANameIsDisplayedAsText(): void
    {
        $this->client->loginUser($this->factory->user(firstname: '<script>alert(1)</script>'));

        $this->client->request('GET', '/mon-compte/');

        self::assertStringNotContainsString('<script>alert(1)', (string) $this->client->getResponse()->getContent());
        self::assertSelectorTextContains('h1', '<script>alert(1)</script>');
    }

    public function testOneDefaultAddressAtATime(): void
    {
        $member = $this->logIn();
        $this->client->request('GET', '/mon-compte/?onglet=adresses');

        $this->client->submitForm("Ajouter l'adresse", [
            'address[label]' => 'Bureau',
            'address[line1]' => '3 place Bellecour',
            'address[postalCode]' => '69002',
            'address[city]' => 'Lyon',
            'address[isDefault]' => '1',
        ]);
        self::assertResponseRedirects('/mon-compte/?onglet=adresses');

        $this->entityManager()->clear();
        $defaults = $this->entityManager()->getRepository(Address::class)->findBy(['user' => $member->getId(), 'isDefault' => true]);
        self::assertSame(['Bureau'], array_map(static fn (Address $address): string => $address->getLabel(), $defaults));

        $this->client->followRedirect();
        $this->client->submitForm('Définir par défaut');
        $page = $this->client->followRedirect();
        self::assertCount(1, $page->selectButton('Définir par défaut'));
        self::assertSelectorTextContains('[data-toasts-target=toast]', 'Adresse par défaut définie');
    }

    public function testAnAddressIsChangedThenDeleted(): void
    {
        $address = $this->logIn()->getDefaultAddress();
        self::assertNotNull($address);
        $this->client->request('GET', '/mon-compte/adresse/'.$address->getId().'/modifier');

        $this->client->submitForm('Enregistrer', ['address[city]' => 'Villeurbanne']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', 'Villeurbanne');

        $this->client->submitForm('Supprimer');
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', "Vous n'avez pas encore d'adresse enregistrée.");
    }

    public function testAnInvalidAddressIsRefused(): void
    {
        $this->logIn($this->factory->user());
        $this->client->request('GET', '/mon-compte/?onglet=adresses');

        $this->client->submitForm("Ajouter l'adresse", ['address[label]' => 'Maison', 'address[postalCode]' => 'abc']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#address_postalCode_error1', "Le code postal n'est pas valide.");
    }

    public function testAMemberDownloadsTheirData(): void
    {
        $member = $this->logIn();
        $this->factory->paidOrder($member, 'CMD-2020-000008');

        $this->client->request('GET', '/mon-compte/mes-donnees');

        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=greengoodies-mes-donnees.json');
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertSame($member->getEmail(), $data['compte']['email']);
        self::assertSame('Lyon', $data['adresses'][0]['ville']);
        self::assertSame('CMD-2020-000008', $data['commandes'][0]['numero']);
        self::assertStringNotContainsString($member->getPassword(), (string) $this->client->getResponse()->getContent());
    }

    public function testDeletingAnAccountErasesEverything(): void
    {
        $member = $this->logIn();
        $id = $member->getId();
        $this->factory->paidOrder($member);
        $this->json('POST', '/panier/ajouter/'.$this->factory->product()->getId(), ['quantity' => 1]);
        $this->json('POST', '/newsletter/inscription', ['email' => $member->getEmail()]);
        $this->client->request('GET', '/mon-compte/?onglet=profil');

        $this->client->submitForm('Supprimer mon compte');

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-toasts-target=toast]', 'Votre compte et vos données ont été supprimés.');
        foreach ([User::class => ['id' => $id], Order::class => ['user' => $id], Address::class => ['user' => $id], NewsletterSubscription::class => []] as $entity => $criteria) {
            self::assertSame(0, $this->entityManager()->getRepository($entity)->count($criteria), $entity);
        }
        $this->client->request('GET', '/mon-compte/');
        self::assertResponseRedirects('/connexion', message: 'La session ne survit pas au compte');
    }

    #[DataProvider('actions')]
    public function testAnotherSiteCannotActForTheMember(string $uri): void
    {
        $address = $this->logIn()->getDefaultAddress();

        $this->client->request('POST', str_replace('{id}', (string) $address?->getId(), $uri), ['_token' => 'csrf-token'], server: self::CROSS_SITE);

        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function actions(): iterable
    {
        yield 'supprimer le compte' => ['/mon-compte/supprimer'];
        yield 'ouvrir l’accès API' => ['/mon-compte/acces-api'];
        yield 'supprimer une adresse' => ['/mon-compte/adresse/{id}/supprimer'];
        yield 'changer l’adresse par défaut' => ['/mon-compte/adresse/{id}/defaut'];
    }
}
