<?php

namespace Kematjaya\URLBundle\Tests\Unit\DependencyInjection;

use Kematjaya\URLBundle\DependencyInjection\URLExtension;
use Kematjaya\URLBundle\URLBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class URLExtensionTest extends TestCase
{
    public function testExtensionLoad(): void
    {
        $extension = new URLExtension();
        $container = new ContainerBuilder();
        $extension->load([], $container);

        $this->assertTrue($container->hasParameter('url'));
        $config = $container->getParameter('url');
        $this->assertIsArray($config);
        $this->assertArrayHasKey('resources_file', $config);
    }

    public function testBundle(): void
    {
        $bundle = new URLBundle();
        $this->assertInstanceOf(Bundle::class, $bundle);
    }
}
