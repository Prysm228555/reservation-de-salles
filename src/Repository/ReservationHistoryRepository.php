<?php

namespace App\Repository;

use App\Entity\ReservationHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReservationHistory>
 */
class ReservationHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReservationHistory::class);
    }

    /**
     * @return ReservationHistory[]
     */
    public function findForUser(?int $ownerId): array
    {
        $queryBuilder = $this->createQueryBuilder('history')
            ->orderBy('history.occurredAt', 'DESC');

        if ($ownerId !== null) {
            $queryBuilder->andWhere('history.ownerId = :ownerId')
                ->setParameter('ownerId', $ownerId);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
