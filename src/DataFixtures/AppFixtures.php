<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Account\AddressInput;
use App\Entity\Address;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : les neuf produits de la boutique (catalogue.json) et un membre avec une adresse.
 *
 * À charger sur un poste de développement seulement : la commande vide la base.
 */
final class AppFixtures extends Fixture
{
    public const string MEMBER_EMAIL = 'membre@exemple.fr';
    public const string MEMBER_PASSWORD = 'tortue-lampe-violon-42';

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::catalogue() as $product) {
            $manager->persist(new Product(...$product));
        }

        $member = new User(self::MEMBER_EMAIL, 'Camille', 'Martin');
        $member->setPassword($this->passwordHasher->hashPassword($member, self::MEMBER_PASSWORD));

        $home = new AddressInput();
        $home->label = 'Maison';
        $home->line1 = '12 rue des Lilas';
        $home->postalCode = '69001';
        $home->city = 'Lyon';
        $address = new Address($member, $home);
        $member->addAddress($address);
        $member->makeDefault($address);

        $manager->persist($member);
        $manager->flush();
    }

    /**
     * @return list<array{name: string, shortDescription: string, longDescription: string, priceCents: int, imageFilename: string}>
     */
    private static function catalogue(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/catalogue.json'), true, flags: \JSON_THROW_ON_ERROR);
    }
}
