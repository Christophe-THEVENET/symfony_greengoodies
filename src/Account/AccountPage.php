<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\Address;
use App\Entity\User;
use App\Form\AddressType;
use App\Form\ProfileType;
use App\Repository\OrderRepository;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * Page « Mon compte » : quatre onglets dans une seule page. Ses formulaires sont traités par leurs contrôleurs, qui la
 * réaffichent avec les erreurs de saisie.
 */
final readonly class AccountPage
{
    public const string OVERVIEW = 'apercu';
    public const string ORDERS = 'commandes';
    public const string ADDRESSES = 'adresses';
    public const string PROFILE = 'profil';
    public const array TABS = [self::OVERVIEW, self::ORDERS, self::ADDRESSES, self::PROFILE];

    public function __construct(
        private Environment $twig,
        private FormFactoryInterface $forms,
        private UrlGeneratorInterface $urls,
        private OrderRepository $orders,
    ) {
    }

    /**
     * @return FormInterface<ProfileInput>
     */
    public function profileForm(User $member): FormInterface
    {
        return $this->forms->create(ProfileType::class, ProfileInput::of($member), [
            'action' => $this->urls->generate('app_profile_update'),
        ]);
    }

    /**
     * Formulaire d'une nouvelle adresse, ou de celle à modifier.
     *
     * @return FormInterface<AddressInput>
     */
    public function addressForm(?Address $address = null, bool $backToCheckout = false): FormInterface
    {
        return $this->forms->create(AddressType::class, null === $address ? new AddressInput() : AddressInput::of($address), [
            'action' => null === $address
                ? $this->urls->generate('app_address_add', $backToCheckout ? ['retour' => 'paiement'] : [])
                : $this->urls->generate('app_address_edit', ['id' => $address->getId()]),
        ]);
    }

    /**
     * @param ?FormInterface<ProfileInput> $profileForm
     * @param ?FormInterface<AddressInput> $addressForm
     */
    public function render(
        User $member,
        string $tab,
        ?FormInterface $profileForm = null,
        ?FormInterface $addressForm = null,
        ?Address $editedAddress = null,
        bool $backToCheckout = false,
    ): Response {
        $profileForm ??= $this->profileForm($member);
        $addressForm ??= $this->addressForm($editedAddress, $backToCheckout);
        $isInvalid = array_any([$profileForm, $addressForm], static fn (FormInterface $form): bool => $form->isSubmitted() && !$form->isValid());

        return new Response($this->twig->render('account/index.html.twig', [
            'member' => $member,
            'orders' => $this->orders->findPaidOf($member),
            'profileForm' => $profileForm->createView(),
            'addressForm' => $addressForm->createView(),
            'editedAddress' => $editedAddress,
            'tab' => \in_array($tab, self::TABS, true) ? $tab : self::OVERVIEW,
        ]), $isInvalid ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK);
    }
}
