<?php

declare(strict_types=1);

namespace App\Entity;

use App\Contact\ContactInput;
use App\Repository\ContactMessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Message du formulaire de contact, effacé au bout d'un an (App\Contact\ContactMessagePurge).
 */
#[ORM\Entity(repositoryClass: ContactMessageRepository::class)]
#[ORM\Table(name: 'contact_message')]
class ContactMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(length: 150)]
    private string $subject;

    #[ORM\Column(type: Types::TEXT)]
    private string $message;

    // Plus jamais remplie : l'adresse IP ne servait à rien. Colonne à supprimer (docs/todo.md)
    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column]
    private bool $handled = false;

    public function __construct(
        ContactInput $input,
        #[ORM\Column]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->name = $input->name;
        $this->email = $input->email;
        $this->subject = $input->subject;
        $this->message = $input->message;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function isHandled(): bool
    {
        return $this->handled;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
