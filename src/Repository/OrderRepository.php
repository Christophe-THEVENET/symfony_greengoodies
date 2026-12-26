<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /**
     * Brouillon d'un membre, avec ses lignes et leurs produits. Le plus récent s'il y en avait plusieurs : l'exiger
     * unique empêchait le membre de se connecter.
     */
    public function findDraftOf(User $member): ?Order
    {
        /** @var list<Order> $drafts */
        $drafts = $this->createQueryBuilder('o')
            ->addSelect('i', 'p')
            ->leftJoin('o.items', 'i')
            ->leftJoin('i.product', 'p')
            ->where('o.user = :member')
            ->andWhere('o.isValid = false')
            ->setParameter('member', $member)
            ->orderBy('o.id', 'DESC')
            ->addOrderBy('i.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $drafts[0] ?? null;
    }

    /**
     * Commandes payées d'un membre, la plus récente d'abord, avec leurs lignes.
     *
     * @return list<Order>
     */
    public function findPaidOf(User $member): array
    {
        /** @var list<Order> $orders */
        $orders = $this->createQueryBuilder('o')
            ->addSelect('i')
            ->leftJoin('o.items', 'i')
            ->where('o.user = :member')
            ->andWhere('o.isValid = true')
            ->setParameter('member', $member)
            ->orderBy('o.createdAt', 'DESC')
            ->addOrderBy('i.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $orders;
    }

    /**
     * Plus grand numéro attribué. Pas celui de la dernière commande créée : payée avant une plus ancienne, elle donnait
     * deux fois le même numéro.
     */
    public function findLastNumber(string $prefix): ?string
    {
        /** @var ?string $number */
        $number = $this->createQueryBuilder('o')
            ->select('MAX(o.orderNumber)')
            ->where('o.orderNumber LIKE :prefix')
            ->setParameter('prefix', $prefix.'%')
            ->getQuery()
            ->getSingleScalarResult();

        return $number;
    }
}
