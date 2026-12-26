<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\Factory;
use App\Tests\Support\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RegistrationTest extends FunctionalTestCase
{
    public function testAVisitorCreatesAnAccountAndKeepsTheCart(): void
    {
        $this->json('POST', '/panier/ajouter/'.$this->factory->product()->getId(), ['quantity' => 2]);

        $this->register();

        self::assertResponseRedirects('/');
        $page = $this->client->followRedirect();
        self::assertSelectorTextContains('[data-toasts-target=toast]', "Bienvenue Zoé\u{A0}!");
        self::assertSame('2', $page->filter('[data-cart-badge]')->text());

        $member = $this->entityManager()->getRepository(User::class)->findOneBy(['email' => 'zoe@exemple.fr']);
        self::assertInstanceOf(User::class, $member);
        self::assertTrue(password_verify(Factory::PASSWORD, $member->getPassword()));
        self::assertSame(['ROLE_USER'], $member->getRoles());
    }

    /**
     * « Password1! » passait, une phrase de quarante caractères était refusée.
     */
    #[DataProvider('passwords')]
    public function testThePasswordMustBeHardToGuess(string $password, ?string $error): void
    {
        $this->register(password: $password);

        if (null === $error) {
            self::assertResponseRedirects('/');

            return;
        }
        self::assertResponseStatusCodeSame(422);
        $field = $this->client->getCrawler()->filter('#registration_form_plainPassword_first');
        self::assertSame('true', $field->attr('aria-invalid'));
        $errorId = 'registration_form_plainPassword_first_error1';
        self::assertStringContainsString($errorId, (string) $field->attr('aria-describedby'));
        self::assertSelectorTextContains('#'.$errorId, $error);
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function passwords(): iterable
    {
        yield 'phrase longue' => ['quatre tortues violettes sous la lampe bleue', null];
        yield 'vide' => ['', 'Entrez un mot de passe.'];
        yield 'trop court' => ['Azerty12!', 'au moins 12 caractères'];
        yield 'courant malgré ses caractères variés' => ['Password1234!', 'trop facile à deviner'];
        yield 'nom du site' => ['greengoodies-2026', 'trop facile à deviner'];
        yield 'répétitif' => ['aaaaaaaaaaaaaaaa', 'trop facile à deviner'];
    }

    public function testTheTwoPasswordsMustMatch(): void
    {
        $this->register(confirmation: 'autre-chose-que-cela');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Les mots de passe doivent être identiques.');
    }

    public function testAnEmailHasOnlyOneAccount(): void
    {
        $this->factory->user('zoe@exemple.fr');

        $this->register();

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Un compte avec cet email existe déjà.');
    }

    public function testTheTermsMustBeAccepted(): void
    {
        $this->register(agreeTerms: false);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Vous devez accepter nos conditions.');
    }

    public function testRegistrationsAreLimitedPerVisitor(): void
    {
        $this->visitLikeInProduction();
        for ($i = 0; $i < 10; ++$i) {
            $this->register(email: 'pas-une-adresse');
            self::assertResponseStatusCodeSame(422);
        }

        $this->register(email: 'pas-une-adresse');

        self::assertResponseStatusCodeSame(429);
        self::assertResponseHasHeader('Retry-After');
        self::assertSelectorTextContains('h1', 'Trop de tentatives');
    }

    public function testAMemberHasNoReasonToRegister(): void
    {
        $this->logIn();

        $this->client->request('GET', '/inscription');

        self::assertResponseRedirects('/');
    }

    private function register(
        string $email = 'zoe@exemple.fr',
        string $password = Factory::PASSWORD,
        ?string $confirmation = null,
        bool $agreeTerms = true,
    ): void {
        $this->client->request('POST', '/inscription', ['registration_form' => [
            'firstname' => 'Zoé',
            'lastname' => 'Durand',
            'email' => $email,
            'plainPassword' => ['first' => $password, 'second' => $confirmation ?? $password],
            '_token' => 'csrf-token',
        ] + ($agreeTerms ? ['agreeTerms' => '1'] : [])]);
    }
}
