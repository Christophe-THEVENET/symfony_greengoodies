<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\Address;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Saisie d'une adresse de livraison.
 */
final class AddressInput
{
    #[Assert\NotBlank(message: 'Le libellé est obligatoire.')]
    #[Assert\Length(max: 60)]
    public string $label = '';

    #[Assert\NotBlank(message: 'L\'adresse est obligatoire.')]
    #[Assert\Length(max: 255)]
    public string $line1 = '';

    #[Assert\Length(max: 255)]
    public ?string $line2 = null;

    #[Assert\NotBlank(message: 'Le code postal est obligatoire.')]
    #[Assert\Regex(pattern: '/^\d{4,10}$/', message: 'Le code postal n\'est pas valide.')]
    public string $postalCode = '';

    #[Assert\NotBlank(message: 'La ville est obligatoire.')]
    #[Assert\Length(max: 100)]
    public string $city = '';

    #[Assert\NotBlank(message: 'Le pays est obligatoire.')]
    #[Assert\Length(max: 100)]
    public string $country = 'France';

    public bool $isDefault = false;

    public static function of(Address $address): self
    {
        $input = new self();
        $input->label = $address->getLabel();
        $input->line1 = $address->getLine1();
        $input->line2 = $address->getLine2();
        $input->postalCode = $address->getPostalCode();
        $input->city = $address->getCity();
        $input->country = $address->getCountry();
        $input->isDefault = $address->isDefault();

        return $input;
    }
}
