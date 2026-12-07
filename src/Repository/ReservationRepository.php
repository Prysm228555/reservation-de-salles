<?php

namespace App\Repository;

use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /** @return Reservation[] */
    public function search(?\App\Entity\Salarie $owner = null, ?string $search = null, ?string $status = null, ?string $date = null, ?int $roomId = null): array
    {
        $qb = $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.salle_id', 'salle')
            ->leftJoin('reservation.salarie_id', 'salarie')
            ->orderBy('reservation.date_reservation', 'DESC')
            ->addOrderBy('reservation.creneau', 'ASC');

        if ($owner !== null) {
            $qb->andWhere('reservation.salarie_id = :owner')->setParameter('owner', $owner);
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $qb->andWhere(
                'LOWER(salle.nom) LIKE LOWER(:search)
                 OR LOWER(salarie.nom) LIKE LOWER(:search)
                 OR LOWER(salarie.prenom) LIKE LOWER(:search)'
            )->setParameter('search', '%'.$search.'%');
        }
        if ($status !== null && $status !== '') {
            $qb->andWhere('LOWER(reservation.statut) = LOWER(:status)')
                ->setParameter('status', $status);
        }
        if ($date !== null && $date !== '') {
            try {
                $parsedDate = new \DateTimeImmutable($date);
                $qb->andWhere('reservation.date_reservation = :date')
                    ->setParameter('date', $parsedDate, \Doctrine\DBAL\Types\Types::DATE_MUTABLE);
            } catch (\Exception) {
                // Ignore malformed date filters.
            }
        }
        if ($roomId !== null) {
            $qb->andWhere('salle.id = :roomId')->setParameter('roomId', $roomId);
        }

        return $qb->getQuery()->getResult();
    }

//    /**
//     * @return Reservation[] Returns an array of Reservation objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('r.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Reservation
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
