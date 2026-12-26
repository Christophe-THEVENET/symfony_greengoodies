<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cart\Cart;
use App\Cart\CartOutput;
use App\Cart\CartStorage;
use App\Cart\QuantityInput;
use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Page du panier, et les quatre actions que ses scripts appellent. Chacune rend le panier à jour.
 */
#[Route('/panier')]
final class CartController extends AbstractController
{
    private const string TOKEN_HEADER = 'X-CSRF-Token';

    public function __construct(
        private readonly CartStorage $cartStorage,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function show(): Response
    {
        return $this->render('cart/index.html.twig', ['cart' => $this->cartStorage->load()]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', requirements: ['id' => '\d{1,9}'], methods: ['POST'], format: 'json')]
    #[IsCsrfTokenValid('cart', self::TOKEN_HEADER, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function add(Product $product, #[MapRequestPayload(acceptFormat: 'json')] QuantityInput $input): JsonResponse
    {
        $cart = $this->cartStorage->update(static fn (Cart $cart) => $cart->add($product, $input->quantity));

        return $this->cartResponse($cart, 'toast.product_added');
    }

    #[Route('/modifier/{id}', name: 'app_cart_update', requirements: ['id' => '\d{1,9}'], methods: ['PUT'], format: 'json')]
    #[IsCsrfTokenValid('cart', self::TOKEN_HEADER, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function update(int $id, #[MapRequestPayload(acceptFormat: 'json')] QuantityInput $input): JsonResponse
    {
        $cart = $this->cartStorage->update(static fn (Cart $cart) => $cart->changeQuantity($id, $input->quantity));

        return $this->cartResponse($cart, 'toast.quantity_updated');
    }

    #[Route('/retirer/{id}', name: 'app_cart_remove', requirements: ['id' => '\d{1,9}'], methods: ['DELETE'], format: 'json')]
    #[IsCsrfTokenValid('cart', self::TOKEN_HEADER, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function remove(int $id): JsonResponse
    {
        $cart = $this->cartStorage->update(static fn (Cart $cart) => $cart->remove($id));

        return $this->cartResponse($cart, 'toast.product_removed');
    }

    #[Route('/vider', name: 'app_cart_clear', methods: ['POST'], format: 'json')]
    #[IsCsrfTokenValid('cart', self::TOKEN_HEADER, tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function clear(): JsonResponse
    {
        $cart = $this->cartStorage->update(static fn (Cart $cart) => $cart->clear());

        return $this->cartResponse($cart, 'toast.cart_cleared');
    }

    private function cartResponse(Cart $cart, string $message): JsonResponse
    {
        return $this->json(['message' => $this->translator->trans($message), 'cart' => CartOutput::of($cart)]);
    }
}
