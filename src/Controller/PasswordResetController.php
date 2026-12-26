<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\ForgottenPasswordInput;
use App\Account\MemberPassword;
use App\Account\NewPasswordInput;
use App\Account\PasswordResetLink;
use App\Account\PasswordResetMailer;
use App\Form\ForgottenPasswordType;
use App\Form\NewPasswordType;
use App\Security\VisitorThrottle;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Mot de passe oublié : demande d'un lien par e-mail, puis choix d'un nouveau mot de passe depuis ce lien.
 */
final class PasswordResetController extends AbstractController
{
    #[Route('/mot-de-passe-oublie', name: 'app_forgotten_password', methods: ['GET', 'POST'])]
    public function request(
        Request $request,
        PasswordResetMailer $mailer,
        EventDispatcherInterface $dispatcher,
        VisitorThrottle $throttle,
        RateLimiterFactoryInterface $passwordResetLimiter,
    ): Response {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(ForgottenPasswordType::class, new ForgottenPasswordInput())->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('security/forgotten_password.html.twig', [
                'form' => $form,
                'isSent' => $request->query->has('envoye'),
            ]);
        }

        $throttle->consume($passwordResetLimiter);
        // Le compte n'est cherché qu'une fois la réponse partie : elle est la même, et aussi rapide, qu'il existe ou non
        $email = $form->getData()->email;
        $dispatcher->addListener(KernelEvents::TERMINATE, static fn () => $mailer->send($email, $request->getLocale()));

        return $this->redirectToRoute('app_forgotten_password', ['envoye' => 1], Response::HTTP_SEE_OTHER);
    }

    #[Route('/nouveau-mot-de-passe', name: PasswordResetLink::ROUTE, methods: ['GET', 'POST'])]
    public function choose(Request $request, PasswordResetLink $link, MemberPassword $password): Response
    {
        $member = $link->findMember($request);
        if (null === $member) {
            return $this->render('security/new_password.html.twig', ['form' => null], new Response(status: Response::HTTP_GONE));
        }

        $form = $this->createForm(NewPasswordType::class, new NewPasswordInput())->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('security/new_password.html.twig', ['form' => $form, 'member' => $member]);
        }

        $password->change($member, (string) $form->getData()->plainPassword);
        $this->addFlash('success', 'new_password.done');

        return $this->redirectToRoute('app_login', status: Response::HTTP_SEE_OTHER);
    }
}
