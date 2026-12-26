<?php

declare(strict_types=1);

namespace App\Twig;

use App\Cart\CartStorage;
use App\Security\CspNonce;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * Fonctions et filtres du site dans ses gabarits.
 */
final readonly class AppExtension
{
    public function __construct(
        private CartStorage $cartStorage,
        private CspNonce $nonce,
    ) {
    }

    #[AsTwigFunction('cart_count')]
    public function cartCount(): int
    {
        return $this->cartStorage->load()->count();
    }

    #[AsTwigFunction('csp_nonce')]
    public function cspNonce(): string
    {
        return $this->nonce->get();
    }

    /**
     * Montant en centimes, écrit dans la langue de la page : « 12,90 € » ou « €12.90 ». Même norme que assets/lib/price.js.
     */
    #[AsTwigFilter('price')]
    public function price(int $cents): string
    {
        $formatter = new \NumberFormatter(\Locale::getDefault(), \NumberFormatter::CURRENCY);

        return (string) $formatter->formatCurrency($cents / 100, 'EUR');
    }
}
