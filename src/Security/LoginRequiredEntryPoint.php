<?php

declare(strict_types=1);

namespace App\Security;

use App\Http\UserFacingException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Page privée demandée sans être connecté : page de connexion, avec un mot d'explication. Un script du site reçoit une
 * erreur 401, qu'il sait afficher.
 */
final readonly class LoginRequiredEntryPoint implements AuthenticationEntryPointInterface
{
    private const string MESSAGE = 'toast.login_required';

    public function __construct(private UrlGeneratorInterface $urls)
    {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if ('json' === $request->attributes->get('_format')) {
            throw new UserFacingException(Response::HTTP_UNAUTHORIZED, self::MESSAGE, $authException);
        }

        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->set('error', self::MESSAGE);
        }

        return new RedirectResponse($this->urls->generate('app_login'));
    }
}
