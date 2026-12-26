<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Contact\ContactInput;
use App\Entity\ContactMessage;
use App\Tests\Support\FunctionalTestCase;

final class ContactTest extends FunctionalTestCase
{
    private const array MESSAGE = [
        'contact[name]' => 'Zoé Durand',
        'contact[email]' => 'zoe@exemple.fr',
        'contact[subject]' => 'Une question',
        'contact[message]' => 'Vos bougies sont-elles rechargeables ?',
    ];

    public function testAVisitorWritesToTheShop(): void
    {
        $this->send(self::MESSAGE);

        self::assertResponseRedirects('/contact');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-toasts-target=toast]', 'Votre message a bien été envoyé.');
        $messages = $this->messages();
        self::assertCount(1, $messages);
        self::assertSame('Vos bougies sont-elles rechargeables ?', $messages[0]->getMessage());
    }

    public function testARobotIsIgnoredWithoutKnowingIt(): void
    {
        $this->send(['contact[website]' => 'https://spam.example'] + self::MESSAGE);

        self::assertResponseRedirects('/contact');
        self::assertCount(0, $this->messages());
    }

    public function testAnIncompleteMessageIsRefused(): void
    {
        $this->send(['contact[email]' => 'pas-une-adresse', 'contact[message]' => 'Court'] + self::MESSAGE);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#contact_email_error1', "L'email n'est pas valide.");
        self::assertSelectorTextContains('#contact_message_error1', 'Le message doit contenir au moins 10 caractères.');
    }

    public function testMessagesAreLimitedPerVisitor(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->send(self::MESSAGE);
        }
        $this->send(self::MESSAGE);

        self::assertResponseStatusCodeSame(429);
        self::assertCount(5, $this->messages());
    }

    public function testMessagesAreErasedAfterAYear(): void
    {
        foreach (['-2 years' => 'Ancien', '-1 month' => 'Récent'] as $age => $subject) {
            $input = new ContactInput();
            $input->name = $input->email = $input->message = 'zoe@exemple.fr';
            $input->subject = $subject;
            $this->entityManager()->persist(new ContactMessage($input, new \DateTimeImmutable($age)));
        }
        $this->entityManager()->flush();
        static::getContainer()->get('cache.app')->deleteItem('purge-messages-contact');

        $this->client->request('GET', '/contact');

        $this->entityManager()->clear();
        self::assertSame(['Récent'], array_map(static fn (ContactMessage $message): string => $message->getSubject(), $this->messages()));
    }

    /**
     * @param array<string, string> $values
     */
    private function send(array $values): void
    {
        $this->client->request('GET', '/contact');
        $this->client->submitForm('Envoyer le message', $values);
    }

    /**
     * @return list<ContactMessage>
     */
    private function messages(): array
    {
        return $this->entityManager()->getRepository(ContactMessage::class)->findAll();
    }
}
