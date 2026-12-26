<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\MemberRegistration;
use App\Account\RegistrationInput;
use App\Form\RegistrationType;
use App\Security\VisitorThrottle;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Translation\TranslatableMessage;

final class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        MemberRegistration $registration,
        Security $security,
        VisitorThrottle $throttle,
        RateLimiterFactoryInterface $registerLimiter,
    ): Response {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(RegistrationType::class, new RegistrationInput());
        if ($request->isMethod('POST')) {
            $throttle->consume($registerLimiter);
            $form->handleRequest($request);
        }
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('security/register.html.twig', ['registrationForm' => $form]);
        }

        $member = $registration->register($form->getData());
        $this->addFlash('success', new TranslatableMessage('toast.welcome', ['%name%' => $member->getFirstname()]));

        return $security->login($member, 'form_login', 'main') ?? $this->redirectToRoute('app_home');
    }
}
