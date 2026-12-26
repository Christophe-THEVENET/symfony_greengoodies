<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\AccountPage;
use App\Entity\Address;
use App\Entity\User;
use App\Security\AddressVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Adresses de livraison du membre, dans l'onglet « Adresses » de son compte.
 */
#[Route('/mon-compte')]
#[IsGranted('ROLE_USER')]
final class AddressController extends AbstractController
{
    public function __construct(
        private readonly AccountPage $page,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/adresses', name: 'app_address_add', methods: ['POST'])]
    public function add(#[CurrentUser] User $member, Request $request, #[MapQueryParameter('retour')] string $back = ''): Response
    {
        $toCheckout = 'paiement' === $back;
        $form = $this->page->addressForm(backToCheckout: $toCheckout)->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->page->render($member, AccountPage::ADDRESSES, addressForm: $form);
        }

        $address = new Address($member, $form->getData());
        $member->addAddress($address);
        if ($form->getData()->isDefault) {
            $member->makeDefault($address);
        }
        $this->entityManager->flush();

        // Venu du paiement, qui demandait une adresse : on y retourne
        return $toCheckout
            ? $this->redirectToRoute('app_checkout', status: Response::HTTP_SEE_OTHER)
            : $this->backToAddresses('toast.address_added');
    }

    #[Route('/adresse/{id}/modifier', name: 'app_address_edit', requirements: ['id' => '\d{1,9}'], methods: ['GET', 'POST'])]
    #[IsGranted(AddressVoter::MANAGE, 'address')]
    public function edit(#[CurrentUser] User $member, Address $address, Request $request): Response
    {
        $form = $this->page->addressForm($address)->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->page->render($member, AccountPage::ADDRESSES, addressForm: $form, editedAddress: $address);
        }

        $address->update($form->getData());
        $form->getData()->isDefault ? $member->makeDefault($address) : $address->markAsDefault(false);
        $this->entityManager->flush();

        return $this->backToAddresses('toast.address_updated');
    }

    #[Route('/adresse/{id}/supprimer', name: 'app_address_delete', requirements: ['id' => '\d{1,9}'], methods: ['POST'])]
    #[IsGranted(AddressVoter::MANAGE, 'address')]
    #[IsCsrfTokenValid('account')]
    public function delete(#[CurrentUser] User $member, Address $address): Response
    {
        $member->removeAddress($address);
        $this->entityManager->flush();

        return $this->backToAddresses('toast.address_deleted');
    }

    #[Route('/adresse/{id}/defaut', name: 'app_address_default', requirements: ['id' => '\d{1,9}'], methods: ['POST'])]
    #[IsGranted(AddressVoter::MANAGE, 'address')]
    #[IsCsrfTokenValid('account')]
    public function makeDefault(#[CurrentUser] User $member, Address $address): Response
    {
        $member->makeDefault($address);
        $this->entityManager->flush();

        return $this->backToAddresses('toast.address_default_set');
    }

    private function backToAddresses(string $message): Response
    {
        $this->addFlash('success', $message);

        return $this->redirectToRoute('app_account', ['onglet' => AccountPage::ADDRESSES], Response::HTTP_SEE_OTHER);
    }
}
