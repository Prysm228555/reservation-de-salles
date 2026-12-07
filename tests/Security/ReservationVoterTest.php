<?php

namespace App\Tests\Security;

use App\Entity\Reservation;
use App\Entity\Salarie;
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

    public function testManagerAndAdministratorCanAccessAnyReservation(): void
    {
        $otherEmployee = (new Salarie())->setRole('ROLE_SALARIE');
        $reservation = (new Reservation())->setSalarieId($otherEmployee);

        foreach (['ROLE_GESTIONNAIRE', 'ROLE_ADMIN'] as $role) {
            $user = (new Salarie())->setRole($role);
            $token = new UsernamePasswordToken($user, 'main', $user->getRoles());

            self::assertSame(
                VoterInterface::ACCESS_GRANTED,
                (new ReservationVoter())->vote($token, $reservation, [ReservationVoter::DELETE]),
            );
        }
    }
}
