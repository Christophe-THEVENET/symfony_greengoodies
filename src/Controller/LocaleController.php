<?php

declare(strict_types=1);

namespace App\Controller;

use App\Locale\LocaleListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class LocaleController
{
    public function __construct(private UrlGeneratorInterface $urls)
    {
    }

    #[Route('/locale/{_locale}', name: 'app_locale', requirements: ['_locale' => 'fr|en'], methods: ['GET'])]
    public function __invoke(Request $request, string $_locale): Response
    {
        // Retour à la page d'où vient le visiteur, jamais vers un autre site
        $referer = (string) $request->headers->get('referer');
        $response = new RedirectResponse(
            str_starts_with($referer, $request->getSchemeAndHttpHost().'/') ? $referer : $this->urls->generate('app_home'),
        );
        $response->headers->setCookie(Cookie::create(LocaleListener::COOKIE, $_locale, new \DateTimeImmutable('+1 year')));

        return $response;
    }
}
