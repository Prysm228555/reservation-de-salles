<?php

namespace App\Tests\Controller;

use App\Entity\Salarie;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityControllerTest extends WebTestCase
{
    public function testLoginPageIsAvailableWithoutAuthentication(): void
    {
        $client = static::createClient();

        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form');
    }

    public function testHomeShowsPresentationPageWithoutAuthentication(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Un espace adapté à chaque moment.');
    }

    public function testAuthenticatedHomeShowsThePersonalDashboard(): void
    {
        $client = static::createClient();
        $user = (new Salarie())
            ->setId(1)
            ->setEmail('ada@example.test')
            ->setRole('ROLE_SALARIE')
            ->setPrenom('Ada')
            ->setNom('Lovelace');
        $reservationRepository = $this->createMock(ReservationRepository::class);
        $reservationRepository->expects(self::once())
            ->method('findUpcomingForEmployee')
            ->with($user)
            ->willReturn([]);
        $client->getContainer()->set(ReservationRepository::class, $reservationRepository);
        $client->loginUser($user);

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Bonjour, Ada');
        self::assertSelectorTextContains('h2', 'Mes prochaines réservations');
    }
}
