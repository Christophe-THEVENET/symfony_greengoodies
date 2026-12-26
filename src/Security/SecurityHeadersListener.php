<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * En-têtes de sécurité de toutes les pages. Ceux des fichiers (images, styles, scripts) sont posés par nginx et par Caddy.
 *
 * La page n'exécute que les scripts du site ; seule la page de paiement charge aussi ceux de Stripe.
 */
#[AsEventListener]
final readonly class SecurityHeadersListener
{
    private const array POLICY = [
        'default-src' => "'self'",
        'img-src' => "'self' data:",
        'object-src' => "'none'",
        'base-uri' => "'self'",
        'form-action' => "'self'",
        'frame-ancestors' => "'none'",
    ];

    // https://docs.stripe.com/security/guide#content-security-policy
    private const array STRIPE_POLICY = [
        'connect-src' => "'self' https://api.stripe.com",
        'frame-src' => 'https://js.stripe.com https://hooks.stripe.com',
    ];

    public function __construct(private CspNonce $nonce)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        // La barre de débogage de Symfony (développement) a ses propres scripts
        if (!$event->isMainRequest() || str_starts_with($request->getPathInfo(), '/_')) {
            return;
        }

        $isCheckout = 'app_checkout' === $request->attributes->get('_route');
        $policy = self::POLICY + ($isCheckout ? self::STRIPE_POLICY : []) + [
            // « strict-dynamic » : un script autorisé peut en charger d'autres (modules, cadre de paiement)
            'script-src' => \sprintf("'self' 'nonce-%s' 'strict-dynamic'", $this->nonce->get()),
            'style-src' => \sprintf("'self' 'nonce-%s'", $this->nonce->get()),
        ];

        $headers = $event->getResponse()->headers;
        $headers->set('Content-Security-Policy', implode('; ', array_map(
            static fn (string $directive, string $sources): string => $directive.' '.$sources,
            array_keys($policy),
            $policy,
        )));
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
    }
}
