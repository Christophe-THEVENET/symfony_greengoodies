<?php

declare(strict_types=1);

namespace App\Api;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Erreurs de l'API publique, dans le format annoncé à ses utilisateurs : {"error": "…", "code": 404}.
 *
 * Après le journal des erreurs de Symfony (priorité 0), avant sa page d'erreur (-128).
 */
#[AsEventListener(priority: -64)]
final class ApiErrorListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : Response::HTTP_INTERNAL_SERVER_ERROR;
        $message = match ($status) {
            Response::HTTP_NOT_FOUND => 'Ressource non trouvée',
            Response::HTTP_METHOD_NOT_ALLOWED => 'Méthode HTTP non autorisée',
            // Le détail d'une panne reste dans le journal
            Response::HTTP_INTERNAL_SERVER_ERROR => 'Une erreur interne est survenue',
            default => 'Une erreur est survenue',
        };

        $event->setResponse(new JsonResponse(
            ['error' => $message, 'code' => $status],
            $status,
            $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [],
        ));
    }
}
