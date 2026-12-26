<?php

declare(strict_types=1);

namespace App\Cart;

use App\Entity\User;
use App\Order\DraftOrders;
use App\Repository\ProductRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Où vit le panier : dans la session d'un visiteur, dans la commande en brouillon d'un membre, qui le retrouve ainsi
 * sur tous ses appareils.
 */
final readonly class CartStorage
{
    private const string SESSION_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private Security $security,
        private DraftOrders $draftOrders,
        private ProductRepository $products,
    ) {
    }

    public function load(): Cart
    {
        $member = $this->member();

        return null !== $member ? $this->draftOrders->cartOf($member) : $this->sessionCart();
    }

    /**
     * Lit le panier, le modifie et le range.
     *
     * @param \Closure(Cart): void $change
     */
    public function update(\Closure $change): Cart
    {
        $member = $this->member();
        if (null !== $member) {
            return $this->draftOrders->update($member, $change);
        }

        $cart = $this->sessionCart();
        $change($cart);
        $quantities = [];
        foreach ($cart->lines() as $line) {
            $quantities[(int) $line->product->getId()] = $line->quantity;
        }
        $this->session()?->set(self::SESSION_KEY, $quantities);

        return $cart;
    }

    /**
     * À la connexion, le panier du visiteur devient celui du membre. S'il en avait déjà un, le sien est gardé.
     */
    public function handOverTo(User $member): void
    {
        $visitorCart = $this->sessionCart();
        if (!$visitorCart->isEmpty() && $this->draftOrders->cartOf($member)->isEmpty()) {
            $this->draftOrders->update($member, static function (Cart $cart) use ($visitorCart): void {
                foreach ($visitorCart->lines() as $line) {
                    $cart->add($line->product, $line->quantity);
                }
            });
        }
        $this->session()?->remove(self::SESSION_KEY);
    }

    private function sessionCart(): Cart
    {
        $cart = new Cart();
        // Un visiteur sans session n'a pas de panier : inutile de lui en ouvrir une
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasPreviousSession() && !$request->getSession()->isStarted()) {
            return $cart;
        }

        /** @var array<int, int> $quantities */
        $quantities = $request->getSession()->get(self::SESSION_KEY, []);
        foreach ($this->products->findBy(['id' => array_keys($quantities)]) as $product) {
            // Une session d'avant le contrôle des quantités peut en contenir d'impossibles
            $cart->add($product, max(1, min($quantities[(int) $product->getId()], CartLine::MAX_QUANTITY)));
        }

        return $cart;
    }

    private function member(): ?User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : null;
    }

    private function session(): ?SessionInterface
    {
        return $this->requestStack->getCurrentRequest()?->getSession();
    }
}
