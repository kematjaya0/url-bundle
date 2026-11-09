<?php

namespace Kematjaya\URLBundle\Tests\Unit\Console;

use Doctrine\Common\Collections\ArrayCollection;
use Kematjaya\URLBundle\Console\RoutingCommand;
use Kematjaya\URLBundle\Factory\RoutingFactoryInterface;
use Kematjaya\URLBundle\Source\RoutingSourceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

class RoutingCommandTest extends TestCase
{
    public function testExecuteSuccess(): void
    {
        $source = $this->createMock(RoutingSourceInterface::class);
        $source->expects($this->once())->method('dump')->willReturn(5);
        $source->method('getPath')->willReturn('/path/to/menu.yaml');

        $factory = $this->createMock(RoutingFactoryInterface::class);
        $factory->expects($this->once())->method('setBasePath')->with('/');
        $factory->method('build')->willReturn(new ArrayCollection(['route1' => true, 'route2' => true]));

        $roleHierarchy = $this->createMock(RoleHierarchyInterface::class);
        $roleHierarchy->method('getReachableRoleNames')->with(['ROLE_SUPER_USER'])->willReturn(['ROLE_SUPER_USER', 'ROLE_ADMIN']);

        $command = new RoutingCommand($source, $factory, $roleHierarchy);
        $tester = new CommandTester($command);
        $tester->setInputs(["/\n"]);

        $exitCode = $tester->execute([]);
        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('success update 5 route in file: /path/to/menu.yaml', $tester->getDisplay());
    }

    public function testExecuteFailureOnException(): void
    {
        $source = $this->createMock(RoutingSourceInterface::class);
        $source->expects($this->once())->method('dump')->willThrowException(new \Exception('Permission denied'));

        $factory = $this->createMock(RoutingFactoryInterface::class);
        $factory->method('build')->willReturn(new ArrayCollection(['route1' => true]));

        $roleHierarchy = $this->createMock(RoleHierarchyInterface::class);
        $roleHierarchy->method('getReachableRoleNames')->willReturn(['ROLE_SUPER_USER']);

        $command = new RoutingCommand($source, $factory, $roleHierarchy);
        $tester = new CommandTester($command);
        $tester->setInputs(["/admin\n"]);

        $exitCode = $tester->execute([]);
        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Permission denied', $tester->getDisplay());
    }
}
