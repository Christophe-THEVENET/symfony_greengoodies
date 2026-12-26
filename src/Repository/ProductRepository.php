<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * @return list<Product>
     */
    public function findCatalogue(): array
    {
        return $this->findBy([], ['id' => 'ASC']);
    }

    /**
     * Autres produits à proposer sous une fiche.
     *
     * @return list<Product>
     */
    public function findOthers(Product $product, int $limit): array
    {
        /** @var list<Product> $others */
        $others = $this->createQueryBuilder('p')
            ->where('p != :product')
            ->setParameter('product', $product)
            ->orderBy('p.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $others;
    }
}
