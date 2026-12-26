<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * « OK » si le site et sa base répondent : contrôle de fin de mise en ligne (scripts/deploie.sh).
 */
final readonly class HealthController
{
    #[Route('/_sante', name: 'app_health', methods: ['GET'])]
    public function __invoke(Connection $connection): Response
    {
        $headers = ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store'];

        try {
            $connection->executeQuery('SELECT 1');
        } catch (Exception) {
            return new Response('Indisponible', Response::HTTP_SERVICE_UNAVAILABLE, $headers);
        }

        return new Response('OK', headers: $headers);
    }
}
