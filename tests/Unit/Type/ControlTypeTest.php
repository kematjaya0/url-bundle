<?php

namespace Kematjaya\URLBundle\Tests\Unit\Type;

use Kematjaya\URLBundle\Type\ControlType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;

class ControlTypeTest extends TestCase
{
    public function testBuildFormAndListener(): void
    {
        $type = new ControlType();
        $builder = $this->createMock(FormBuilderInterface::class);
        $builder->method('getName')->willReturn('item');

        $listener = null;
        $builder->expects($this->once())
            ->method('addEventListener')
            ->with(FormEvents::POST_SET_DATA, $this->callback(function ($callback) use (&$listener): bool {
                $listener = $callback;
                return is_callable($callback);
            }));

        $type->buildForm($builder, []);

        $this->assertNotNull($listener);

        $form = $this->createMock(FormInterface::class);
        $form->expects($this->exactly(2))->method('add');

        $event = new FormEvent($form, [
            'item_index' => true,
            'item_edit' => false,
        ]);

        $listener($event);
    }
}
