<?php

namespace App\Tests\Controller;

use App\Controller\SiteController;
use App\Entity\Salarie;
use App\Entity\Site;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SiteControllerTest extends TestCase
{
    public function testEmployeeCannotViewAnotherSitesDetails(): void
    {
        $employee = (new Salarie())->setSiteId((new Site())->setId(1));
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($employee);
        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn($token);
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects(self::once())
            ->method('isGranted')
            ->with('ROLE_GESTIONNAIRE')
            ->willReturn(false);

        $services = [
            'security.authorization_checker' => $authorizationChecker,
            'security.token_storage' => $tokenStorage,
        ];
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => isset($services[$id]));
        $container->method('get')->willReturnCallback(static fn (string $id): object => $services[$id]);

        $controller = new SiteController();
        $controller->setContainer($container);

        $this->expectException(NotFoundHttpException::class);
        $controller->show((new Site())->setId(2));
    }
}
