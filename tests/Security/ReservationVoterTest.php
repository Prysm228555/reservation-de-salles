<?php

namespace App\Tests\Security;

use App\Entity\Reservation;
use App\Entity\Salarie;
use App\Entity\Salle;
use App\Entity\Site;
use App\Security\ReservationVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class ReservationVoterTest extends TestCase
{
    public function testEmployeeCanOnlyAccessTheirOwnReservation(): void
    {
        $employee = (new Salarie())->setRole('ROLE_SALARIE');
        $otherEmployee = (new Salarie())->setRole('ROLE_SALARIE');
        $ownReservation = (new Reservation())->setSalarieId($employee);
        $otherReservation = (new Reservation())->setSalarieId($otherEmployee);
        $token = new UsernamePasswordToken($employee, 'main', $employee->getRoles());
        $voter = new ReservationVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $ownReservation, [ReservationVoter::EDIT]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $ownReservation, [ReservationVoter::CREATE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $otherReservation, [ReservationVoter::CREATE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $otherReservation, [ReservationVoter::EDIT]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $otherReservation, [ReservationVoter::DELETE]));
    }

    public function testManagerCanOnlyAccessReservationsAtTheirSite(): void
    {
        $site = (new Site())->setId(1);
        $otherSite = (new Site())->setId(2);
        $manager = (new Salarie())->setRole('ROLE_GESTIONNAIRE')->setSiteId($site);
        $employee = (new Salarie())->setRole('ROLE_SALARIE')->setSiteId($site);
        $otherSiteEmployee = (new Salarie())->setRole('ROLE_SALARIE')->setSiteId($otherSite);
        $ownSiteReservation = (new Reservation())
            ->setSalleId((new Salle())->setSiteId($site))
            ->setSalarieId($employee);
        $foreignRoomReservation = (new Reservation())
            ->setSalleId((new Salle())->setSiteId($otherSite))
            ->setSalarieId($employee);
        $foreignEmployeeReservation = (new Reservation())
            ->setSalleId((new Salle())->setSiteId($site))
            ->setSalarieId($otherSiteEmployee);
        $token = new UsernamePasswordToken($manager, 'main', $manager->getRoles());
        $voter = new ReservationVoter();

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote($token, $ownSiteReservation, [ReservationVoter::EDIT]),
        );
        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote($token, $foreignRoomReservation, [ReservationVoter::EDIT]),
        );
        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote($token, $foreignEmployeeReservation, [ReservationVoter::EDIT]),
        );
    }

    public function testAdministratorCanAccessReservationsAtAnySite(): void
    {
        $otherSite = (new Site())->setId(2);
        $admin = (new Salarie())->setRole('ROLE_ADMIN')->setSiteId((new Site())->setId(1));
        $reservation = (new Reservation())
            ->setSalleId((new Salle())->setSiteId($otherSite))
            ->setSalarieId((new Salarie())->setSiteId($otherSite));
        $token = new UsernamePasswordToken($admin, 'main', $admin->getRoles());

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            (new ReservationVoter())->vote($token, $reservation, [ReservationVoter::DELETE]),
        );
    }
}
