<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\Factory;
use App\Tests\Support\FunctionalTestCase;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Log\LoggerInterface;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;

final class PasswordResetTest extends FunctionalTestCase
{
    use ClockSensitiveTrait;

    private const string NEW_PASSWORD = 'cerise-nuage-tambour-7';

    public function testAMemberReceivesALink(): void
    {
        $this->factory->user('zoe@exemple.fr', 'Zoé');
        $this->client->request('GET', '/connexion');
        $this->client->clickLink("Mot de passe oublié\u{A0}?");
        self::assertSelectorTextContains('h1', 'Mot de passe oublié');

        // L'e-mail part à l'adresse du compte, pas à celle de la demande
        $this->askForALink('ZOE@exemple.fr');

        self::assertResponseRedirects('/mot-de-passe-oublie?envoye=1', 303);
        $email = $this->sentEmail();
        self::assertSame('zoe@exemple.fr', $email->getTo()[0]->toString());
        self::assertEmailAddressContains($email, 'From', 'contact@greengoodies.eu');
        self::assertEmailSubjectContains($email, 'Choisissez un nouveau mot de passe');
        self::assertEmailTextBodyContains($email, 'Bonjour Zoé,');
        $link = $this->linkIn($email);
        self::assertStringStartsWith(self::ORIGIN.'/nouveau-mot-de-passe?', $link);
        self::assertEmailHtmlBodyContains($email, htmlspecialchars($link));

        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Regardez vos e-mails');
    }

    /**
     * Ni la réponse, ni sa durée ne disent si une adresse a un compte.
     */
    public function testAnUnknownAddressGetsTheSameAnswerButNoEmail(): void
    {
        $this->askForALink('inconnu@exemple.fr');

        self::assertResponseRedirects('/mot-de-passe-oublie?envoye=1', 303);
        self::assertEmailCount(0);
    }

    public function testTheAnswerLeavesBeforeTheEmail(): void
    {
        $member = $this->factory->user();
        $this->client->disableReboot();
        $sentWithTheAnswer = null;
        static::getContainer()->get(EventDispatcherInterface::class)->addListener(
            KernelEvents::RESPONSE,
            static function () use (&$sentWithTheAnswer): void {
                $sentWithTheAnswer = \count(self::getMailerEvents());
            },
        );

        $this->askForALink($member->getEmail());

        self::assertSame(0, $sentWithTheAnswer);
        self::assertEmailCount(1);
    }

    public function testTheLinkChangesThePasswordOnlyOnce(): void
    {
        $member = $this->factory->user();
        $link = $this->linkSentTo($member);
        $this->client->request('GET', $link);
        self::assertResponseIsSuccessful();

        $this->choosePassword($link, self::NEW_PASSWORD);

        self::assertResponseRedirects('/connexion', 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-toasts-target=toast]', 'Votre mot de passe est changé.');
        self::assertTrue($this->hasPassword($member, self::NEW_PASSWORD));

        $this->choosePassword($link, 'encore-un-autre-tambour');
        self::assertResponseStatusCodeSame(410);
        self::assertSelectorTextContains('h1', 'Ce lien ne marche plus');
        self::assertTrue($this->hasPassword($member, self::NEW_PASSWORD));
    }

    public function testTheLinkLastsOneHour(): void
    {
        $clock = self::mockTime();
        $link = $this->linkSentTo($this->factory->user());

        $clock->sleep(3590);
        $this->client->request('GET', $link);
        self::assertResponseIsSuccessful();

        $clock->sleep(20);
        $this->client->request('GET', $link);
        self::assertResponseStatusCodeSame(410);
    }

    /**
     * Le lien d'un membre n'ouvre pas le compte d'un autre.
     */
    #[TestWith(['membre'])]
    #[TestWith(['empreinte'])]
    #[TestWith(['_expiration'])]
    #[TestWith(['_hash'])]
    public function testAnAlteredLinkIsRefused(string $parameter): void
    {
        $other = $this->factory->user();
        $link = $this->linkSentTo($this->factory->user());
        $altered = (string) preg_replace("/\\b$parameter=[^&]+/", $parameter.'='.('membre' === $parameter ? $other->getId() : '4102444800'), $link);
        self::assertNotSame($link, $altered);

        $this->choosePassword($altered, self::NEW_PASSWORD);

        self::assertResponseStatusCodeSame(410);
        self::assertTrue($this->hasPassword($other, Factory::PASSWORD));
    }

    public function testTheNewPasswordMustBeHardToGuess(): void
    {
        $member = $this->factory->user();

        $this->choosePassword($this->linkSentTo($member), 'Password1234!');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'trop facile à deviner');
        self::assertTrue($this->hasPassword($member, Factory::PASSWORD));
    }

    /**
     * Un voleur connecté avec l'ancien mot de passe est mis dehors.
     */
    public function testTheOpenSessionsAreClosed(): void
    {
        $member = $this->logIn();
        $this->client->request('GET', '/mon-compte/');
        self::assertResponseIsSuccessful();
        $session = $this->client->getCookieJar()->all();

        $this->client = $this->newVisitor();
        $this->choosePassword($this->linkSentTo($member), self::NEW_PASSWORD);

        array_walk($session, fn (Cookie $cookie) => $this->client->getCookieJar()->set($cookie));
        $this->client->request('GET', '/mon-compte/');
        self::assertResponseRedirects('/connexion');
    }

    public function testRequestsAreLimitedPerVisitor(): void
    {
        $this->visitLikeInProduction();
        for ($i = 0; $i < 5; ++$i) {
            $this->askForALink("inconnu$i@exemple.fr");
            self::assertResponseStatusCodeSame(303);
        }

        $this->askForALink('inconnu@exemple.fr');

        self::assertResponseStatusCodeSame(429);
        self::assertSelectorTextContains('h1', 'Trop de tentatives');
    }

    public function testAMemberReceivesThreeLinksPerHourAtMost(): void
    {
        $member = $this->factory->user();
        foreach ([1, 1, 1, 0] as $emails) {
            $this->client = $this->newVisitor();
            $this->askForALink($member->getEmail());

            self::assertResponseRedirects('/mot-de-passe-oublie?envoye=1', 303);
            self::assertEmailCount($emails);
        }
    }

    public function testTheEmailFollowsTheLanguageOfTheVisitor(): void
    {
        $member = $this->factory->user();
        $this->client->getCookieJar()->set(new Cookie('gg_lang', 'en'));

        $this->askForALink($member->getEmail());

        self::assertEmailSubjectContains($this->sentEmail(), 'Choose a new password');
        self::assertEmailTextBodyContains($this->sentEmail(), 'Hello Alice,');
        self::assertEmailHtmlBodyContains($this->sentEmail(), '<html lang="en">');
    }

    /**
     * Le visiteur a déjà sa réponse. La panne est notée, sans l'adresse du membre que cite le serveur d'envoi.
     */
    public function testAFailureOfTheMailServerIsLoggedWithoutTheAddress(): void
    {
        $member = $this->factory->user();
        $this->client->disableReboot();
        static::getContainer()->get(LoggerInterface::class)->pushHandler($log = new TestHandler());
        static::getContainer()->get(EventDispatcherInterface::class)->addListener(
            MessageEvent::class,
            static fn () => throw new TransportException('550 <'.$member->getEmail().'>: mailbox full'),
        );

        $this->askForALink($member->getEmail());

        self::assertResponseRedirects('/mot-de-passe-oublie?envoye=1', 303);
        self::assertTrue($log->hasErrorThatPasses(static fn (LogRecord $record): bool => '550 <(adresse)>: mailbox full' === ($record->context['reason'] ?? null)));
    }

    /**
     * Le lien reprend le nom du site demandé : un nom inconnu enverrait le membre chez un pirate.
     */
    public function testAnotherHostNameIsRefused(): void
    {
        $member = $this->factory->user();

        $this->client->request('POST', 'https://pirate.example/mot-de-passe-oublie', ['forgotten_password' => [
            'email' => $member->getEmail(),
            '_token' => 'csrf-token',
        ]], server: ['HTTP_HOST' => 'pirate.example', 'HTTP_ORIGIN' => 'https://pirate.example']);

        self::assertResponseStatusCodeSame(400);
        self::assertEmailCount(0);
    }

    public function testAMemberAlreadyLoggedInHasNoReasonToAsk(): void
    {
        $this->logIn();

        $this->client->request('GET', '/mot-de-passe-oublie');

        self::assertResponseRedirects('/');
    }

    private function askForALink(string $email): void
    {
        $this->client->request('POST', '/mot-de-passe-oublie', ['forgotten_password' => ['email' => $email, '_token' => 'csrf-token']]);
    }

    private function choosePassword(string $link, string $password): void
    {
        $this->client->request('POST', $link, ['new_password' => [
            'plainPassword' => ['first' => $password, 'second' => $password],
            '_token' => 'csrf-token',
        ]]);
    }

    private function linkSentTo(User $member): string
    {
        $this->askForALink($member->getEmail());

        return $this->linkIn($this->sentEmail());
    }

    private function sentEmail(): Email
    {
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);

        return $email;
    }

    private function linkIn(Email $email): string
    {
        self::assertSame(1, preg_match('~https://\S+~', (string) $email->getTextBody(), $matches));

        return $matches[0];
    }

    private function hasPassword(User $member, string $password): bool
    {
        $hash = $this->entityManager()->getConnection()->fetchOne('SELECT password FROM `user` WHERE id = ?', [$member->getId()]);

        return password_verify($password, (string) $hash);
    }
}
