<?php

namespace App\Tests\Controller;

use App\Controller\SalleController;
use App\Entity\Salarie;
use App\Entity\Salle;
use App\Entity\Site;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class SalleControllerTest extends TestCase
{
    public function testManagerCannotEditRoomAtAnotherSite(): void
    {
        $manager = (new Salarie())->setSiteId((new Site())->setId(1));
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($manager);
        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn($token);
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects(self::once())
            ->method('isGranted')
            ->with('ROLE_ADMIN')
            ->willReturn(false);

        $services = [
            'security.authorization_checker' => $authorizationChecker,
            'security.token_storage' => $tokenStorage,
        ];
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => isset($services[$id]));
        $container->method('get')->willReturnCallback(static fn (string $id): object => $services[$id]);

        $controller = new SalleController();
        $controller->setContainer($container);

        $this->expectException(NotFoundHttpException::class);
        $controller->edit(
            new Request(),
            (new Salle())->setSiteId((new Site())->setId(2)),
            $this->createStub(EntityManagerInterface::class),
        );
    }
}
