<?php

namespace Kematjaya\URLBundle\Tests\Unit;

use Doctrine\Common\Collections\ArrayCollection;
use Kematjaya\URLBundle\Console\RoutingCommand;
use Kematjaya\URLBundle\Factory\RoutingFactoryInterface;
use Kematjaya\URLBundle\Repository\URLRepositoryInterface;
use Kematjaya\URLBundle\Source\RoutingSourceInterface;
use Kematjaya\URLBundle\Tests\Fixtures\ArrayRoutingSource;
use Kematjaya\URLBundle\Transformer\AccessControlTransformer;
use Kematjaya\URLBundle\Type\AccessControlType;
use Kematjaya\URLBundle\Type\ControlType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

class TypeAndConsoleTest extends TestCase
{
    public function testControlTypeBuildsCheckboxes(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([new ControlType()], []))
            ->getFormFactory();

        $form = $factory->createNamed('item', ControlType::class, ['item_edit' => true, 'item_delete' => false]);

        $this->assertTrue($form->has('item_edit'));
        $this->assertSame('edit', $form->get('item_edit')->getConfig()->getOption('label'));
        $this->assertFalse($form->get('item_delete')->getData());
    }

    public function testAccessControlTypeBuildsGroupedControls(): void
    {
        $repository = $this->createMock(URLRepositoryInterface::class);
        $repository->expects($this->once())->method('findAll')->with('ROLE_ADMIN')->willReturn([
            'item' => ['item_edit' => true],
            'empty' => [],
        ]);
        $type = new AccessControlType(
            new AccessControlTransformer(new ArrayRoutingSource()),
            $repository
        );
        $factory = Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([$type, new ControlType()], []))
            ->getFormFactory();

        $form = $factory->create(AccessControlType::class, null, ['role' => 'ROLE_ADMIN']);

        $this->assertSame('ROLE_ADMIN', $form->get('role')->getData());
        $this->assertTrue($form->has('item'));
        $this->assertFalse($form->has('empty'));
    }

    public function testRoutingCommandDumpsRoutes(): void
    {
        $source = $this->createMock(RoutingSourceInterface::class);
        $source->expects($this->once())->method('dump')->with([
            'item_index' => ['ROLE_SUPER_USER', 'ROLE_ADMINISTRATOR'],
            'item_edit' => ['ROLE_SUPER_USER', 'ROLE_ADMINISTRATOR'],
        ])->willReturn(2);
        $source->method('getPath')->willReturn('/tmp/url.yaml');
        $factory = $this->createMock(RoutingFactoryInterface::class);
        $factory->expects($this->once())->method('setBasePath')->with('/admin');
        $factory->method('build')->willReturn(new ArrayCollection([
            'item_index' => false, 'item_edit' => false,
        ]));
        $hierarchy = $this->createMock(RoleHierarchyInterface::class);
        $hierarchy->method('getReachableRoleNames')->with(['ROLE_SUPER_USER'])->willReturn(['ROLE_SUPER_USER', 'ROLE_ADMINISTRATOR']);
        $tester = new CommandTester(new RoutingCommand($source, $factory, $hierarchy));
        $tester->setInputs(['/admin']);

        $this->assertSame(0, $tester->execute([]));
        $this->assertStringContainsString('success update 2 route', $tester->getDisplay());
    }

    public function testRoutingCommandReportsDumpFailure(): void
    {
        $source = $this->createMock(RoutingSourceInterface::class);
        $source->method('dump')->willThrowException(new \RuntimeException('disk full'));
        $factory = $this->createMock(RoutingFactoryInterface::class);
        $factory->method('build')->willReturn(new ArrayCollection());
        $hierarchy = $this->createMock(RoleHierarchyInterface::class);
        $hierarchy->method('getReachableRoleNames')->willReturn([]);
        $tester = new CommandTester(new RoutingCommand($source, $factory, $hierarchy));
        $tester->setInputs(['/']);

        $this->assertSame(1, $tester->execute([]));
        $this->assertStringContainsString('disk full', $tester->getDisplay());
    }
}
