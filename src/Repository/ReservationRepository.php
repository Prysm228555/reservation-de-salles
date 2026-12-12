<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Salarie;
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

    public function countForSite(int $siteId): int
    {
        return (int) $this->createQueryBuilder('reservation')
            ->select('COUNT(reservation.id)')
            ->innerJoin('reservation.salle_id', 'salle')
            ->innerJoin('salle.site_id', 'site')
            ->andWhere('site.id = :siteId')
            ->setParameter('siteId', $siteId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function hasConflictingReservation(Reservation $reservation): bool
    {
        $queryBuilder = $this->createQueryBuilder('reservation')
            ->select('COUNT(reservation.id)')
            ->andWhere('reservation.salle_id = :room')
            ->andWhere('reservation.date_reservation = :date')
            ->andWhere('reservation.creneau = :slot')
            ->andWhere('reservation.statut IN (:statuses)')
            ->setParameter('room', $reservation->getSalleId())
            ->setParameter('date', $reservation->getDateReservation(), \Doctrine\DBAL\Types\Types::DATE_MUTABLE)
            ->setParameter('slot', $reservation->getCreneau())
            ->setParameter('statuses', ['Confirmée', 'Terminée']);

        if ($reservation->getId() !== null) {
            $queryBuilder->andWhere('reservation.id != :id')
                ->setParameter('id', $reservation->getId());
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult() > 0;
    }

    public function hasConflictingEmployeeReservation(Reservation $reservation): bool
    {
        $employee = $reservation->getSalarieId();
        if ($employee === null) {
            return false;
        }

        $queryBuilder = $this->createQueryBuilder('reservation')
            ->select('COUNT(reservation.id)')
            ->andWhere('reservation.salarie_id = :employee')
            ->andWhere('reservation.date_reservation = :date')
            ->andWhere('reservation.creneau = :slot')
            ->andWhere('reservation.statut IN (:statuses)')
            ->setParameter('employee', $employee)
            ->setParameter('date', $reservation->getDateReservation(), \Doctrine\DBAL\Types\Types::DATE_MUTABLE)
            ->setParameter('slot', $reservation->getCreneau())
            ->setParameter('statuses', ['Confirmée', 'Terminée']);

        if ($reservation->getId() !== null) {
            $queryBuilder->andWhere('reservation.id != :id')
                ->setParameter('id', $reservation->getId());
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * @return Reservation[]
     */
    public function findUpcomingForEmployee(Salarie $employee): array
    {
        return $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.salle_id', 'salle')
            ->addSelect('salle')
            ->andWhere('reservation.salarie_id = :employee')
            ->andWhere('reservation.date_reservation >= :today')
            ->andWhere('reservation.statut = :status')
            ->setParameter('employee', $employee)
            ->setParameter('today', new \DateTime('today'), \Doctrine\DBAL\Types\Types::DATE_MUTABLE)
            ->setParameter('status', 'Confirmée')
            ->orderBy('reservation.date_reservation', 'ASC')
            ->addOrderBy('CASE WHEN reservation.creneau = :morning THEN 0 ELSE 1 END', 'ASC')
            ->setParameter('morning', 'Matin')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Reservation[]
     */
    public function findPast(?Salarie $owner): array
    {
        $queryBuilder = $this->createQueryBuilder('reservation')
            ->andWhere('(reservation.date_reservation < :today OR reservation.statut IN (:statuses))')
            ->setParameter('today', new \DateTime('today'), \Doctrine\DBAL\Types\Types::DATE_MUTABLE)
            ->setParameter('statuses', ['Terminée'])
            ->orderBy('reservation.date_reservation', 'DESC')
            ->addOrderBy('reservation.creneau', 'ASC');

        if ($owner !== null) {
            $queryBuilder->andWhere('reservation.salarie_id = :owner')
                ->setParameter('owner', $owner);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    /** @return Reservation[] */
    public function search(
        ?Salarie $owner = null,
        ?string $search = null,
        ?string $status = null,
        ?string $date = null,
        ?int $roomId = null,
        ?int $siteId = null,
    ): array
    {
        $qb = $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.salle_id', 'salle')
            ->leftJoin('reservation.salarie_id', 'salarie')
            ->andWhere('reservation.date_reservation >= :today')
            ->setParameter('today', new \DateTime('today'), \Doctrine\DBAL\Types\Types::DATE_MUTABLE)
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
            $parsedDate = \DateTime::createFromFormat('!Y-m-d', $date);
            $dateErrors = \DateTime::getLastErrors();
            if (
                $parsedDate !== false
                && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
                && $parsedDate->format('Y-m-d') === $date
            ) {
                $qb->andWhere('reservation.date_reservation = :date')
                    ->setParameter('date', $parsedDate, \Doctrine\DBAL\Types\Types::DATE_MUTABLE);
            }
        }
        if ($roomId !== null) {
            $qb->andWhere('salle.id = :roomId')->setParameter('roomId', $roomId);
        }
        if ($siteId !== null) {
            $qb->leftJoin('salle.site_id', 'site')
                ->andWhere('site.id = :siteId')
                ->setParameter('siteId', $siteId);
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
