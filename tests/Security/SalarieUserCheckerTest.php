<?php

namespace App\Tests\Security;

use App\Entity\Salarie;
use App\Security\SalarieUserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\DisabledException;

class SalarieUserCheckerTest extends TestCase
{
    public function testActiveEmployeeCanAuthenticate(): void
    {
        $this->expectNotToPerformAssertions();

        (new SalarieUserChecker())->checkPreAuth((new Salarie())->setActif(true));
    }

    public function testInactiveEmployeeCannotAuthenticate(): void
    {
        $employee = (new Salarie())->setActif(false);
        $exception = null;

        try {
            (new SalarieUserChecker())->checkPreAuth($employee);
        } catch (DisabledException $exception) {
        }

        self::assertInstanceOf(DisabledException::class, $exception);
        self::assertSame($employee, $exception->getUser());
    }

    public function testEmployeeWithoutActiveStatusCannotAuthenticate(): void
    {
        $this->expectException(DisabledException::class);

        (new SalarieUserChecker())->checkPreAuth(new Salarie());
    }
}
