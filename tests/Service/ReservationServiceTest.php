<?php

namespace App\Tests\Service;

use App\Entity\Reservation;
use App\Entity\Salarie;
use App\Entity\Salle;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class ReservationServiceTest extends TestCase
{
    public function testRejectsReservationOnDisallowedDay(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('rollBack');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $repository = $this->createMock(ReservationRepository::class);
        $repository->expects(self::never())->method('hasConflictingReservation');
        $reservation = (new Reservation())
            ->setDateReservation(new \DateTime('2026-12-12'))
            ->setCreneau('Matin')
            ->setStatut('Confirmée')
            ->setSalleId(new Salle())
            ->setSalarieId(new Salarie());

        $errors = (new ReservationService($entityManager, $repository))
            ->create($reservation, new Salarie(), [1, 2, 3, 4, 5]);

        self::assertContains(
            'Cette date ne fait pas partie des jours autorisés pour les réservations.',
            $errors,
        );
    }

    public function testRejectsSlotAlreadyReservedInTheSameRoom(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('rollBack');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::exactly(2))->method('lock');
        $entityManager->expects(self::never())->method('persist');

        $employee = new Salarie();
        $repository = $this->createMock(ReservationRepository::class);
        $repository->expects(self::once())
            ->method('hasConflictingReservation')
            ->willReturn(true);
        $reservation = (new Reservation())
            ->setDateReservation(new \DateTime('2026-12-07'))
            ->setCreneau('Après-midi')
            ->setStatut('Confirmée')
            ->setSalleId(new Salle())
            ->setSalarieId($employee);

        $errors = (new ReservationService($entityManager, $repository))
            ->create($reservation, new Salarie(), [1, 2, 3, 4, 5]);

        self::assertContains('Cette salle est déjà réservée à cette date et sur ce créneau.', $errors);
    }

    public function testRejectsEmployeeWithAnotherReservationAtTheSameTime(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('rollBack');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::never())->method('persist');

        $employee = new Salarie();
        $reservation = (new Reservation())
            ->setDateReservation(new \DateTime('2026-12-07'))
            ->setCreneau('Après-midi')
            ->setStatut('Confirmée')
            ->setSalleId(new Salle())
            ->setSalarieId($employee);
        $repository = $this->createMock(ReservationRepository::class);
        $repository->expects(self::once())
            ->method('hasConflictingReservation')
            ->willReturn(false);
        $repository->expects(self::once())
            ->method('hasConflictingEmployeeReservation')
            ->willReturn(true);

        $errors = (new ReservationService($entityManager, $repository))
            ->create($reservation, $employee, [1, 2, 3, 4, 5]);

        self::assertContains('Vous avez déjà une réservation à cette date et sur ce créneau.', $errors);
    }

    public function testRejectsSlotOutsideTheAvailableChoices(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('rollBack');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::never())->method('persist');

        $repository = $this->createMock(ReservationRepository::class);
        $repository->expects(self::never())->method('hasConflictingReservation');
        $reservation = (new Reservation())
            ->setDateReservation(new \DateTime('2026-12-07'))
            ->setCreneau('Soir')
            ->setStatut('Confirmée')
            ->setSalleId(new Salle())
            ->setSalarieId(new Salarie());

        $errors = (new ReservationService($entityManager, $repository))
            ->create($reservation, new Salarie(), [1, 2, 3, 4, 5]);

        self::assertContains('Le créneau sélectionné n’est pas valide.', $errors);
    }

    public function testAllowsWeekendWhenConfiguredByAdministrator(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('commit');

        $reservation = (new Reservation())
            ->setDateReservation(new \DateTime('2026-12-12'))
            ->setCreneau('Matin')
            ->setStatut('Confirmée')
            ->setSalleId(new Salle())
            ->setSalarieId(new Salarie());
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::exactly(2))->method('lock');
        $entityManager->expects(self::exactly(2))->method('persist');
        $entityManager->expects(self::exactly(2))
            ->method('flush')
            ->willReturnCallback(static function () use ($reservation): void {
                $reservation->setId(17);
            });

        $repository = $this->createMock(ReservationRepository::class);
        $repository->expects(self::once())
            ->method('hasConflictingReservation')
            ->willReturn(false);
        $repository->expects(self::once())
            ->method('hasConflictingEmployeeReservation')
            ->willReturn(false);

        $errors = (new ReservationService($entityManager, $repository))
            ->create($reservation, new Salarie(), [1, 2, 3, 4, 5, 6, 7]);

        self::assertSame([], $errors);
    }
}
