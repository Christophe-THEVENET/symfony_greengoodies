<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Erreurs des adresses appelées par les scripts du site (panier, paiement, newsletter), au format normalisé
 * « Problem Details » (RFC 9457). L'API publique (/api) garde le format annoncé à ses utilisateurs.
 *
 * Après le journal des erreurs de Symfony (priorité 0), avant sa page d'erreur (-128).
 */
#[AsEventListener(priority: -64)]
final readonly class ProblemDetailsListener
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if ('json' !== $request->attributes->get('_format') || str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : Response::HTTP_INTERNAL_SERVER_ERROR;

        $event->setResponse(new JsonResponse(
            [
                'type' => 'about:blank',
                'title' => Response::$statusTexts[$status] ?? 'Error',
                'status' => $status,
                'detail' => $this->detail($exception),
            ],
            $status,
            ['Content-Type' => 'application/problem+json'] + ($exception instanceof HttpExceptionInterface ? $exception->getHeaders() : []),
        ));
    }

    private function detail(\Throwable $exception): string
    {
        if ($exception instanceof UserFacingException) {
            return $this->translator->trans($exception->getMessage());
        }

        $violations = $exception->getPrevious();
        if ($violations instanceof ValidationFailedException && 0 < \count($violations->getViolations())) {
            return (string) $violations->getViolations()->get(0)->getMessage();
        }

        // Le message d'origine peut nommer une table ou un serveur : il reste dans le journal
        return $this->translator->trans($exception instanceof TooManyRequestsHttpException ? 'toast.too_many' : 'toast.unexpected_error');
    }
}
