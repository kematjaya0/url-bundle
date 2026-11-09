<?php

namespace Kematjaya\URLBundle\Tests\Unit\Type;

use Kematjaya\URLBundle\Repository\URLRepositoryInterface;
use Kematjaya\URLBundle\Transformer\AccessControlTransformer;
use Kematjaya\URLBundle\Type\AccessControlType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AccessControlTypeTest extends TestCase
{
    public function testConfigureOptions(): void
    {
        $transformer = $this->createMock(AccessControlTransformer::class);
        $repo = $this->createMock(URLRepositoryInterface::class);
        $type = new AccessControlType($transformer, $repo);

        $resolver = new OptionsResolver();
        $type->configureOptions($resolver);

        $this->assertTrue($resolver->isRequired('role'));
    }

    public function testBuildForm(): void
    {
        $transformer = $this->createMock(AccessControlTransformer::class);
        $repo = $this->createMock(URLRepositoryInterface::class);
        $repo->expects($this->once())->method('findAll')->with('ROLE_ADMIN')->willReturn([
            'admin_group' => [
                'admin_dashboard' => ['name' => 'admin_dashboard', 'path' => '/admin', 'role' => ['ROLE_ADMIN']],
            ],
            'empty_group' => [],
        ]);

        $type = new AccessControlType($transformer, $repo);

        $builder = $this->createMock(FormBuilderInterface::class);
        $builder->expects($this->exactly(2))->method('add')->willReturnSelf();
        $builder->expects($this->once())->method('addModelTransformer')->with($transformer);

        $type->buildForm($builder, ['role' => 'ROLE_ADMIN']);
    }
}
