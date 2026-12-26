<?php

declare(strict_types=1);

namespace App\Account;

use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Envoie à un membre le lien qui change son mot de passe.
 */
final readonly class PasswordResetMailer
{
    public function __construct(
        private UserRepository $members,
        private PasswordResetLink $link,
        private RateLimiterFactoryInterface $passwordResetPerMemberLimiter,
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Rien ne part pour une adresse sans compte, ni pour un membre qui a déjà reçu assez de liens. Personne ne le dit au
     * visiteur : il apprendrait quelles adresses ont un compte.
     */
    public function send(string $email, string $locale): void
    {
        $member = $this->members->findOneBy(['email' => $email]);
        if (null === $member || !$this->passwordResetPerMemberLimiter->create((string) $member->getId())->consume()->isAccepted()) {
            return;
        }

        $message = new TemplatedEmail()
            // L'adresse du compte, jamais celle de la demande : la base ne les compare pas à la lettre près
            ->to($member->getEmail())
            ->subject($this->translator->trans('email.password_reset.subject', locale: $locale))
            ->locale($locale)
            ->textTemplate('email/password_reset.txt.twig')
            ->htmlTemplate('email/password_reset.html.twig')
            ->context(['firstname' => $member->getFirstname(), 'link' => $this->link->for($member)]);

        try {
            $this->mailer->send($message);
        } catch (TransportExceptionInterface $exception) {
            // La réponse d'un serveur d'envoi cite souvent l'adresse du destinataire : elle n'entre pas dans le journal
            $this->logger->error('Lien de mot de passe non envoyé : {reason}', [
                'reason' => preg_replace('/[^\s<>"]+@[^\s<>"]+/', '(adresse)', $exception->getMessage()),
            ]);
        }
    }
}
