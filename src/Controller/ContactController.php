<?php

declare(strict_types=1);

namespace App\Controller;

use App\Contact\ContactInput;
use App\Entity\ContactMessage;
use App\Form\ContactType;
use App\Security\VisitorThrottle;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        EntityManagerInterface $entityManager,
        ClockInterface $clock,
        VisitorThrottle $throttle,
        RateLimiterFactoryInterface $contactLimiter,
    ): Response {
        $form = $this->createForm(ContactType::class, new ContactInput())->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('contact/index.html.twig', ['contactForm' => $form]);
        }

        $throttle->consume($contactLimiter);
        // Un robot reçoit la même réponse qu'un humain : il ne sait pas qu'il a été reconnu
        if (!$form->getData()->isFromRobot()) {
            $entityManager->persist(new ContactMessage($form->getData(), $clock->now()));
            $entityManager->flush();
        }
        $this->addFlash('success', 'contact.success');

        return $this->redirectToRoute('app_contact', status: Response::HTTP_SEE_OTHER);
    }
}
