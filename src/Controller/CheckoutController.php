<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cart\CartStorage;
use App\Entity\User;
use App\Order\OrderPayment;
use App\Payment\PaymentUnavailableException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Paiement du panier. La carte est saisie dans un cadre de Stripe : ce site ne la voit jamais.
 */
#[Route('/checkout')]
#[IsGranted('ROLE_USER')]
final class CheckoutController extends AbstractController
{
    public function __construct(private readonly OrderPayment $orderPayment)
    {
    }

    #[Route('', name: 'app_checkout', methods: ['GET'])]
    public function show(
        CartStorage $cartStorage,
        #[CurrentUser] User $member,
        #[Autowire('%env(STRIPE_PUBLIC_KEY)%')] string $stripePublicKey,
    ): Response {
        $cart = $cartStorage->load();
        if ($cart->isEmpty()) {
            return $this->redirectToRoute('app_cart');
        }

        $address = $member->getDefaultAddress();
        if (null === $address) {
            $this->addFlash('error', 'checkout.address_required');

            return $this->redirectToRoute('app_account', ['onglet' => 'adresses', 'retour' => 'paiement']);
        }

        return $this->render('checkout/index.html.twig', [
            'cart' => $cart,
            'address' => $address,
            'stripePublicKey' => $stripePublicKey,
        ]);
    }

    /**
     * Prépare le paiement et donne au navigateur de quoi le finir chez Stripe.
     */
    #[Route('/intent', name: 'app_checkout_intent', methods: ['POST'], format: 'json')]
    #[IsCsrfTokenValid('checkout', 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function start(#[CurrentUser] User $member): JsonResponse
    {
        return $this->json(['clientSecret' => $this->orderPayment->start($member)->clientSecret]);
    }

    /**
     * Retour de Stripe, qui ajoute à l'adresse le numéro du paiement.
     */
    #[Route('/confirmation', name: 'app_checkout_confirmation', methods: ['GET'])]
    public function confirmation(#[CurrentUser] User $member, #[MapQueryParameter('payment_intent')] ?string $paymentId = null): Response
    {
        if (null === $paymentId || '' === $paymentId) {
            return $this->redirectToRoute('app_cart');
        }

        try {
            $order = $this->orderPayment->confirm($member, $paymentId);
        } catch (PaymentUnavailableException) {
            $order = null;
        }

        return $this->render('checkout/confirmation.html.twig', ['order' => $order]);
    }
}
