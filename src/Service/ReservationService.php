<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\ReservationHistory;
use App\Entity\Salarie;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    private const ALLOWED_SLOTS = ['Matin', 'Après-midi'];
    private const BLOCKING_STATUSES = ['Confirmée', 'Terminée'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    /**
     * @param int[] $allowedDays
     *
     * @return string[] Validation errors
     */
    public function create(Reservation $reservation, Salarie $actor, array $allowedDays): array
    {
        return $this->persistWithHistory($reservation, $actor, $allowedDays, 'created');
    }

    /**
     * @param int[] $allowedDays
     *
     * @return string[] Validation errors
     */
    public function update(
        Reservation $reservation,
        Salarie $actor,
        array $allowedDays,
        array $beforeData,
    ): array {
        return $this->persistWithHistory($reservation, $actor, $allowedDays, 'updated', $beforeData);
    }

    public function delete(Reservation $reservation, Salarie $actor): void
    {
        $snapshot = $this->snapshot($reservation);
        $owner = $reservation->getSalarieId();
        $reservationId = $reservation->getId() ?? throw new \LogicException('A persisted reservation must have an identifier.');

        $this->entityManager->wrapInTransaction(function () use ($reservation, $actor, $snapshot, $owner, $reservationId): void {
            $this->lockRoom($reservation);
            $this->entityManager->persist(new ReservationHistory(
                $reservationId,
                $owner?->getId(),
                $this->employeeName($owner),
                $actor->getId(),
                $this->employeeName($actor),
                'deleted',
                $snapshot,
                $snapshot,
            ));
            $this->entityManager->remove($reservation);
        });
    }

    /**
     * @return array{date: ?string, slot: ?string, room: ?string, status: ?string, employee: string}
     */
    public function snapshot(Reservation $reservation): array
    {
        $owner = $reservation->getSalarieId();

        return [
            'date' => $reservation->getDateReservation()?->format('Y-m-d'),
            'slot' => $reservation->getCreneau(),
            'room' => $reservation->getSalleId()?->getNom(),
            'status' => $reservation->getStatut(),
            'employee' => $this->employeeName($owner),
        ];
    }

    /**
     * @param int[] $allowedDays
     * @param array<string, mixed>|null $beforeData
     *
     * @return string[] Validation errors
     */
    private function persistWithHistory(
        Reservation $reservation,
        Salarie $actor,
        array $allowedDays,
        string $action,
        ?array $beforeData = null,
    ): array {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $this->lockRoom($reservation);
            $this->lockEmployee($reservation);
            $errors = $this->validateAvailability($reservation, $allowedDays);
            if ($errors !== []) {
                $connection->rollBack();

                return $errors;
            }

            $this->entityManager->persist($reservation);
            $this->entityManager->flush();
            $owner = $reservation->getSalarieId();
            $this->entityManager->persist(new ReservationHistory(
                $reservation->getId(),
                $owner?->getId(),
                $this->employeeName($owner),
                $actor->getId(),
                $this->employeeName($actor),
                $action,
                $beforeData,
                $this->snapshot($reservation),
            ));
            $this->entityManager->flush();
            $connection->commit();

            return [];
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param int[] $allowedDays
     *
     * @return string[]
     */
    public function validateAvailability(Reservation $reservation, array $allowedDays): array
    {
        $errors = [];
        $date = $reservation->getDateReservation();
        $room = $reservation->getSalleId();
        $employee = $reservation->getSalarieId();
        $slot = $reservation->getCreneau();
        $status = $reservation->getStatut();

        $isAllowedDay = $date !== null && in_array((int) $date->format('N'), $allowedDays, true);
        if (!$isAllowedDay) {
            $errors[] = 'Cette date ne fait pas partie des jours autorisés pour les réservations.';
        }
        $isAllowedSlot = in_array($slot, self::ALLOWED_SLOTS, true);
        if (!$isAllowedSlot) {
            $errors[] = 'Le créneau sélectionné n’est pas valide.';
        }
        if ($room === null) {
            $errors[] = 'Veuillez sélectionner une salle.';
        }
        if ($employee === null) {
            $errors[] = 'Veuillez sélectionner un salarié.';
        } elseif ($isAllowedDay && $isAllowedSlot && in_array($status, self::BLOCKING_STATUSES, true)
            && $room !== null) {
            if ($this->reservationRepository->hasConflictingReservation($reservation)) {
                $errors[] = 'Cette salle est déjà réservée à cette date et sur ce créneau.';
            }
            if ($this->reservationRepository->hasConflictingEmployeeReservation($reservation)) {
                $errors[] = 'Vous avez déjà une réservation à cette date et sur ce créneau.';
            }
        }

        return $errors;
    }

    private function lockRoom(Reservation $reservation): void
    {
        $room = $reservation->getSalleId();
        if ($room !== null) {
            $this->entityManager->lock($room, LockMode::PESSIMISTIC_WRITE);
        }
    }

    private function lockEmployee(Reservation $reservation): void
    {
        $employee = $reservation->getSalarieId();
        if ($employee !== null) {
            $this->entityManager->lock($employee, LockMode::PESSIMISTIC_WRITE);
        }
    }

    private function employeeName(?Salarie $employee): string
    {
        return $employee === null ? '—' : trim($employee->getPrenom().' '.$employee->getNom());
    }
}
