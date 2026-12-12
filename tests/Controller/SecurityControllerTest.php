<?php

namespace App\Tests\Controller;

use App\Controller\SecurityController;
use App\Entity\Salarie;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityControllerTest extends WebTestCase
{
    public function testAuthenticatedUserIsRedirectedAwayFromLogin(): void
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn(new Salarie());
        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn($token);
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/');

        $container = new ContainerBuilder();
        $container->set('security.token_storage', $tokenStorage);
        $container->set('router', $router);

        $controller = new SecurityController();
        $controller->setContainer($container);
        $response = $controller->login($this->createStub(AuthenticationUtils::class));

        self::assertSame('/', $response->headers->get('Location'));
    }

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
