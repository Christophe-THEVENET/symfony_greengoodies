<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\ProductOutput;
use App\Entity\User;
use App\Repository\ProductRepository;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * API publique : adresses et format utilisés par des programmes extérieurs (docs/adr/0002-api-publique.md).
 */
#[OA\Tag('Produits')]
final class ApiController extends AbstractController
{
    #[Route('/api/products', name: 'api_products', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    #[OA\Get(summary: 'Tous les produits de la boutique')]
    #[OA\Response(response: 200, description: 'Catalogue', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: ProductOutput::class))))]
    #[OA\Response(response: 401, description: 'Jeton absent, invalide ou expiré')]
    #[OA\Response(response: 403, description: 'Accès API non activé dans le compte du membre')]
    public function products(#[CurrentUser] User $member, ProductRepository $products): JsonResponse
    {
        if (!$member->isApiAccessEnabled()) {
            return $this->json(['error' => 'API access not enabled'], Response::HTTP_FORBIDDEN);
        }

        return $this->json(array_map(ProductOutput::of(...), $products->findCatalogue()));
    }
}
