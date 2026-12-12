<?php

namespace App\Repository;

use App\Entity\Salle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Salle>
 */
class SalleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Salle::class);
    }

    public function countForSite(int $siteId): int
    {
        return (int) $this->createQueryBuilder('salle')
            ->select('COUNT(salle.id)')
            ->innerJoin('salle.site_id', 'site')
            ->andWhere('site.id = :siteId')
            ->setParameter('siteId', $siteId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return Salle[] */
    public function search(?string $search = null, ?int $siteId = null, ?int $minimumCapacity = null, ?int $equipmentId = null): array
    {
        $qb = $this->createQueryBuilder('salle')
            ->leftJoin('salle.site_id', 'site')
            ->leftJoin('salle.equipements', 'equipement')
            ->orderBy('salle.nom', 'ASC')
            ->distinct();

        $search = trim((string) $search);
        if ($search !== '') {
            $qb->andWhere('LOWER(salle.nom) LIKE LOWER(:search) OR LOWER(site.nom) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }
        if ($siteId !== null) {
            $qb->andWhere('site.id = :siteId')->setParameter('siteId', $siteId);
        }
        if ($minimumCapacity !== null) {
            $qb->andWhere('salle.capacite >= :minimumCapacity')->setParameter('minimumCapacity', $minimumCapacity);
        }
        if ($equipmentId !== null) {
            $qb->andWhere('equipement.id = :equipmentId')->setParameter('equipmentId', $equipmentId);
        }

        return $qb->getQuery()->getResult();
    }

//    /**
//     * @return Salle[] Returns an array of Salle objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Salle
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
