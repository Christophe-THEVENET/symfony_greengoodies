<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\AccountPage;
use App\Account\AccountRemoval;
use App\Account\PersonalDataExport;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mon-compte')]
#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    public function __construct(
        private readonly AccountPage $page,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/', name: 'app_account', methods: ['GET'])]
    public function show(
        #[CurrentUser] User $member,
        #[MapQueryParameter('onglet')] string $tab = AccountPage::OVERVIEW,
        #[MapQueryParameter('retour')] string $back = '',
    ): Response {
        return $this->page->render($member, $tab, backToCheckout: 'paiement' === $back);
    }

    #[Route('/profil', name: 'app_profile_update', methods: ['POST'])]
    public function updateProfile(#[CurrentUser] User $member, Request $request): Response
    {
        $form = $this->page->profileForm($member)->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->page->render($member, AccountPage::PROFILE, profileForm: $form);
        }

        $member->rename($form->getData()->firstname, $form->getData()->lastname);
        $this->entityManager->flush();

        return $this->backToProfile('toast.profile_updated');
    }

    #[Route('/acces-api', name: 'app_account_toggle_api', methods: ['POST'])]
    #[IsCsrfTokenValid('account')]
    public function toggleApiAccess(#[CurrentUser] User $member): Response
    {
        $member->toggleApiAccess();
        $this->entityManager->flush();

        return $this->backToProfile($member->isApiAccessEnabled() ? 'toast.api_enabled' : 'toast.api_disabled');
    }

    /**
     * Toutes les données du membre, dans un fichier (RGPD).
     */
    #[Route('/mes-donnees', name: 'app_account_export', methods: ['GET'])]
    public function export(#[CurrentUser] User $member, PersonalDataExport $export): JsonResponse
    {
        $response = $this->json($export->of($member), context: ['json_encode_options' => \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES]);
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'greengoodies-mes-donnees.json'));

        return $response;
    }

    #[Route('/supprimer', name: 'app_account_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('account')]
    public function delete(#[CurrentUser] User $member, AccountRemoval $removal, Security $security): Response
    {
        // Déconnexion d'abord : la session ne doit pas survivre au compte
        $security->logout(false);
        $removal->remove($member);
        $this->addFlash('success', 'toast.account_deleted');

        return $this->redirectToRoute('app_home', status: Response::HTTP_SEE_OTHER);
    }

    private function backToProfile(string $message): Response
    {
        $this->addFlash('success', $message);

        return $this->redirectToRoute('app_account', ['onglet' => AccountPage::PROFILE], Response::HTTP_SEE_OTHER);
    }
}
