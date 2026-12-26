<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Account\AddressInput;
use App\Cart\Cart;
use App\Entity\Address;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Données des tests : chacun crée exactement ce dont il a besoin.
 */
final class Factory
{
    public const string PASSWORD = 'tortue-lampe-violon-42';

    private static int $sequence = 0;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function user(?string $email = null, string $firstname = 'Alice'): User
    {
        $user = new User($email ?? \sprintf('membre%d@exemple.fr', ++self::$sequence), $firstname, 'Martin');
        // Empreinte de coût minimal : le calcul n'est pas l'objet des tests
        $user->setPassword(password_hash(self::PASSWORD, \PASSWORD_BCRYPT, ['cost' => 4]));

        return $this->save($user);
    }

    public function userWithAddress(?string $email = null): User
    {
        $user = $this->user($email);
        $user->makeDefault($this->address($user));
        $this->entityManager->flush();

        return $user;
    }

    public function address(User $user, string $label = 'Maison'): Address
    {
        $input = new AddressInput();
        $input->label = $label;
        $input->line1 = '12 rue des Lilas';
        $input->postalCode = '69001';
        $input->city = 'Lyon';
        $address = new Address($user, $input);
        $user->addAddress($address);

        return $this->save($address);
    }

    public function product(int $priceCents = 1000, string $name = 'Savon'): Product
    {
        return $this->save(new Product(
            \sprintf('%s %d', $name, ++self::$sequence),
            'Savon doux au lait d’avoine',
            'Un savon doux, fabriqué à Lyon, pour toute la famille.',
            $priceCents,
            'savon.png',
        ));
    }

    /**
     * Commande déjà payée : un produit à 50 €, port offert, remise de 10 %.
     */
    public function paidOrder(User $user, ?string $number = null): Order
    {
        $cart = new Cart();
        $cart->add($this->product(5000), 1);
        $order = new Order($user, new \DateTimeImmutable());
        $order->fillFrom($cart);
        $order->confirm(
            $number ?? \sprintf('CMD-2020-%06d', ++self::$sequence),
            $cart->totalCents(),
            $user->getDefaultAddress(),
            new \DateTimeImmutable(),
        );

        return $this->save($order);
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    private function save(object $entity): object
    {
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return $entity;
    }
}
