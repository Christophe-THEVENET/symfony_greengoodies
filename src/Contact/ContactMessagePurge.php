<?php

declare(strict_types=1);

namespace App\Contact;

use App\Repository\ContactMessageRepository;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

/**
 * Efface les messages de contact au bout d'un an, comme l'annonce la page « Confidentialité ». Une fois par jour, après
 * l'envoi d'une page au visiteur : aucune tâche planifiée à installer sur le serveur.
 */
#[AsEventListener(event: TerminateEvent::class)]
final readonly class ContactMessagePurge
{
    public const string RETENTION = '1 year';

    public function __construct(
        private ContactMessageRepository $messages,
        private CacheItemPoolInterface $cache,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(): void
    {
        $done = $this->cache->getItem('purge-messages-contact');
        if ($done->isHit()) {
            return;
        }
        $this->cache->save($done->set(true)->expiresAfter(new \DateInterval('P1D')));

        $this->messages->deleteOlderThan($this->clock->now()->modify('-'.self::RETENTION));
    }
}
