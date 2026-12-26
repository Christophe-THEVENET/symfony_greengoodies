<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\NewsletterSubscription;
use App\Newsletter\NewsletterInput;
use App\Repository\NewsletterSubscriptionRepository;
use App\Security\VisitorThrottle;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Contracts\Translation\TranslatorInterface;

final class NewsletterController extends AbstractController
{
    #[Route('/newsletter/inscription', name: 'app_newsletter_subscribe', methods: ['POST'], format: 'json')]
    #[IsCsrfTokenValid('newsletter', 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function __invoke(
        #[MapRequestPayload(acceptFormat: 'json')] NewsletterInput $input,
        NewsletterSubscriptionRepository $subscriptions,
        EntityManagerInterface $entityManager,
        ClockInterface $clock,
        TranslatorInterface $translator,
        VisitorThrottle $throttle,
        RateLimiterFactoryInterface $newsletterLimiter,
    ): JsonResponse {
        $throttle->consume($newsletterLimiter);
        // Même réponse si l'adresse est déjà inscrite : le formulaire ne dit pas qui est abonné
        if (!$subscriptions->isSubscribed($input->email)) {
            $entityManager->persist(new NewsletterSubscription($input->email, $clock->now()));
            $entityManager->flush();
        }

        return $this->json(['message' => $translator->trans('newsletter.subscribed')], Response::HTTP_CREATED);
    }
}
