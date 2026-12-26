<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ContactMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ContactMessage>
 */
class ContactMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactMessage::class);
    }

    public function deleteOlderThan(\DateTimeImmutable $limit): int
    {
        /** @var int $deleted */
        $deleted = $this->createQueryBuilder('m')
            ->delete()
            ->where('m.createdAt < :limit')
            ->setParameter('limit', $limit)
            ->getQuery()
            ->execute();

        return $deleted;
    }
}
