<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /** Étiquettes de la maquette : la boutique de démonstration ne mesure pas ses ventes. */
    private const array TAGS = [
        'kit-d-hygiene-recyclable' => 'best_seller',
        'shot-tropical' => 'new',
        'bougie-lavande-patchouli' => 'favorite',
        'savon-bio' => 'handmade',
    ];

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function __invoke(ProductRepository $products): Response
    {
        return $this->render('home/index.html.twig', ['products' => $products->findCatalogue(), 'tags' => self::TAGS]);
    }
}
