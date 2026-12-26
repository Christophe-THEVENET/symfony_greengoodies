<?php

declare(strict_types=1);

namespace App\Locale;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Affiche le site dans la langue choisie par le visiteur, gardée dans un cookie.
 *
 * Avant le routeur (priorité 32) : même une page introuvable s'affiche dans la bonne langue.
 */
#[AsEventListener(priority: 40)]
final readonly class LocaleListener
{
    public const string COOKIE = 'gg_lang';

    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private array $enabledLocales,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $locale = $event->getRequest()->cookies->getString(self::COOKIE);
        // Le visiteur peut écrire n'importe quoi dans un cookie
        if ($event->isMainRequest() && \in_array($locale, $this->enabledLocales, true)) {
            $event->getRequest()->setLocale($locale);
        }
    }
}
