<?php

namespace App\Repository;

use App\Entity\Salarie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Salarie>
 */
class SalarieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Salarie::class);
    }

    /** @return Salarie[] */
    public function search(?string $search = null, ?string $role = null, ?int $siteId = null, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('salarie')
            ->leftJoin('salarie.site_id', 'site')
            ->orderBy('salarie.nom', 'ASC')
            ->addOrderBy('salarie.prenom', 'ASC');

        $search = trim((string) $search);
        if ($search !== '') {
            $qb->andWhere(
                'LOWER(salarie.nom) LIKE LOWER(:search)
                 OR LOWER(salarie.prenom) LIKE LOWER(:search)
                 OR LOWER(salarie.email) LIKE LOWER(:search)'
            )->setParameter('search', '%'.$search.'%');
        }
        if ($role !== null) {
            $qb->andWhere('salarie.role = :role')->setParameter('role', $role);
        }
        if ($siteId !== null) {
            $qb->andWhere('site.id = :siteId')->setParameter('siteId', $siteId);
        }
        if ($status === 'active') {
            $qb->andWhere('salarie.actif = true');
        } elseif ($status === 'inactive') {
            $qb->andWhere('salarie.actif = false');
        }

        return $qb->getQuery()->getResult();
    }

//    /**
//     * @return Salarie[] Returns an array of Salarie objects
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

//    public function findOneBySomeField($value): ?Salarie
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
