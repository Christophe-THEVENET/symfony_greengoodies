<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    private const int RELATED_PRODUCTS = 4;

    #[Route('/produit/{slug}', name: 'app_product_show', methods: ['GET'])]
    public function __invoke(#[MapEntity(mapping: ['slug' => 'slug'])] Product $product, ProductRepository $products): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
            'relatedProducts' => $products->findOthers($product, self::RELATED_PRODUCTS),
        ]);
    }
}
