<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\base;

use yii\base\Behavior;
use yii\base\Component;
use yii\base\Event;
use yii\base\InvalidConfigException;
use yii\base\UnknownMethodException;
use yii\behaviors\AttributeTypecastBehavior;
use yiiunit\data\base\ForwardingHandlerSentinel;
use yiiunit\data\base\StringHandlerBehavior;
use yiiunit\TestCase;

function globalEventHandler($event)
{
    $event->sender->eventHandled = true;
}

function globalEventHandler2($event)
{
    $event->sender->eventHandled = true;
    $event->handled = true;
}

/**
 * @group base
 */
class ComponentTest extends TestCase
{
    /**
     * @var NewComponent|null
     */
    protected $component;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication();
        $this->component = new NewComponent();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->component = null;
        gc_enable();
        gc_collect_cycles();
    }

    public function testClone(): void
    {
        $component = new NewComponent();
        $behavior = new NewBehavior();
        $component->attachBehavior('a', $behavior);
        $this->assertSame($behavior, $component->getBehavior('a'));
        $component->on('test', static fn () => null);
        $this->assertTrue($component->hasEventHandlers('test'));
        $component->on('*', static fn () => null);
        $this->assertTrue($component->hasEventHandlers('foo'));

        $clone = clone $component;
        $this->assertNotSame($component, $clone);
        $this->assertNull($clone->getBehavior('a'));
        $this->assertFalse($clone->hasEventHandlers('test'));
        $this->assertFalse($clone->hasEventHandlers('foo'));
        $this->assertFalse($clone->hasEventHandlers('*'));
    }

    public function testHasProperty(): void
    {
        $this->assertTrue($this->component->hasProperty('Text'));
        $this->assertTrue($this->component->hasProperty('text'));
        $this->assertFalse($this->component->hasProperty('Caption'));
        $this->assertTrue($this->component->hasProperty('content'));
        $this->assertFalse($this->component->hasProperty('content', false));
        $this->assertFalse($this->component->hasProperty('Content'));
    }

    public function testCanGetProperty(): void
    {
        $this->assertTrue($this->component->canGetProperty('Text'));
        $this->assertTrue($this->component->canGetProperty('text'));
        $this->assertFalse($this->component->canGetProperty('Caption'));
        $this->assertTrue($this->component->canGetProperty('content'));
        $this->assertFalse($this->component->canGetProperty('content', false));
        $this->assertFalse($this->component->canGetProperty('Content'));
    }

    public function testCanSetProperty(): void
    {
        $this->assertTrue($this->component->canSetProperty('Text'));
        $this->assertTrue($this->component->canSetProperty('text'));
        $this->assertFalse($this->component->canSetProperty('Object'));
        $this->assertFalse($this->component->canSetProperty('Caption'));
        $this->assertTrue($this->component->canSetProperty('content'));
        $this->assertFalse($this->component->canSetProperty('content', false));
        $this->assertFalse($this->component->canSetProperty('Content'));

        // behavior
        $this->assertFalse($this->component->canSetProperty('p2'));
        $behavior = new NewBehavior();
        $this->component->attachBehavior('a', $behavior);
        $this->assertTrue($this->component->canSetProperty('p2'));
        $this->component->detachBehavior('a');
    }

    public function testGetProperty(): void
    {
        $this->assertSame('default', $this->component->Text);
        $this->expectException('yii\base\UnknownPropertyException');
        // @phpstan-ignore property.notFound (We intentionally access a non-existent property to test that an exception is thrown)
        $value2 = $this->component->Caption;
    }

    public function testSetProperty(): void
    {
        $value = 'new value';
        $this->component->Text = $value;
        $this->assertEquals($value, $this->component->Text);
        $this->expectException('yii\base\UnknownPropertyException');
        // @phpstan-ignore property.notFound (We intentionally access a non-existent property to test that an exception is thrown)
        $this->component->NewMember = $value;
    }

    public function testIsset(): void
    {
        $this->assertTrue(isset($this->component->Text));
        $this->assertNotEmpty($this->component->Text);

        $this->component->Text = '';
        $this->assertTrue(isset($this->component->Text));
        $this->assertEmpty($this->component->Text);

        $this->component->Text = null;
        $this->assertFalse(isset($this->component->Text));
        $this->assertEmpty($this->component->Text);

        $this->assertFalse(isset($this->component->p2));
        $component = $this->component;
        $component->attachBehavior('a', new NewBehavior());
        $component->setP2('test');
        $this->assertTrue(isset($component->p2));
    }

    public function testCallUnknownMethod(): void
    {
        $this->expectException('yii\base\UnknownMethodException');
        // @phpstan-ignore method.notFound (We intentionally call a non-existent method to test that an exception is thrown)
        $this->component->unknownMethod();
    }

    public function testUnset(): void
    {
        unset($this->component->Text);
        $this->assertFalse(isset($this->component->Text));
        $this->assertEmpty($this->component->Text);

        $component = $this->component;
        $component->attachBehavior('a', new NewBehavior());
        $component->setP2('test');
        $this->assertEquals('test', $component->getP2());

        unset($component->p2);
        $this->assertNull($component->getP2());
    }

    public function testUnsetReadonly(): void
    {
        $this->expectException('yii\base\InvalidCallException');
        unset($this->component->object);
    }

    public function testOn(): void
    {
        $this->assertFalse($this->component->hasEventHandlers('click'));
        $this->component->on('click', static fn () => null);
        $this->assertTrue($this->component->hasEventHandlers('click'));

        $this->assertFalse($this->component->hasEventHandlers('click2'));
        $p = 'on click2';
        // @phpstan-ignore property.notFound (Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
        $this->component->$p = 'foo2';
        $this->assertTrue($this->component->hasEventHandlers('click2'));
    }

    /**
     * @depends testOn
     */
    public function testOff(): void
    {
        $handler1 = static fn () => null;
        $handler2 = static fn () => null;
        $handler3 = static fn () => null;

        $this->assertFalse($this->component->hasEventHandlers('click'));
        $this->component->on('click', $handler1);
        $this->assertTrue($this->component->hasEventHandlers('click'));
        $this->component->off('click', $handler1);
        $this->assertFalse($this->component->hasEventHandlers('click'));

        $this->component->on('click2', $handler1);
        $this->component->on('click2', $handler2);
        $this->component->on('click2', $handler3);
        $this->assertTrue($this->component->hasEventHandlers('click2'));
        $this->component->off('click2', $handler3);
        $this->assertTrue($this->component->hasEventHandlers('click2'));
        $this->component->off('click2');
        $this->assertFalse($this->component->hasEventHandlers('click2'));
    }

    /**
     * @depends testOn
     */
    public function testTrigger(): void
    {
        $this->component->on('click', [$this->component, 'myEventHandler']);
        $this->assertFalse($this->component->eventHandled);
        $this->assertNull($this->component->event);
        $this->component->raiseEvent();
        $this->assertTrue($this->component->eventHandled);
        $this->assertEquals('click', $this->component->event->name);
        $this->assertEquals($this->component, $this->component->event->sender);
        $this->assertFalse($this->component->event->handled);

        $eventRaised = false;
        $this->component->on('click', function ($event) use (&$eventRaised): void {
            $eventRaised = true;
        });
        $this->component->raiseEvent();
        $this->assertTrue($eventRaised);

        // raise event w/o parameters
        $eventRaised = false;
        $this->component->on('test', function ($event) use (&$eventRaised): void {
            $eventRaised = true;
        });
        $this->component->trigger('test');
        $this->assertTrue($eventRaised);
    }

    /**
     * @depends testOn
     */
    public function testOnWildcard(): void
    {
        $this->assertFalse($this->component->hasEventHandlers('group.click'));
        $this->component->on('group.*', static fn () => null);
        $this->assertTrue($this->component->hasEventHandlers('group.click'));
        $this->assertFalse($this->component->hasEventHandlers('category.click'));
    }

    /**
     * @depends testOnWildcard
     * @depends testOff
     */
    public function testOffWildcard(): void
    {
        $handler1 = static fn () => null;
        $handler2 = static fn () => null;
        $handler3 = static fn () => null;

        $this->assertFalse($this->component->hasEventHandlers('group.click'));
        $this->component->on('group.*', $handler1);
        $this->assertTrue($this->component->hasEventHandlers('group.click'));
        $this->component->off('*', $handler1);
        $this->assertTrue($this->component->hasEventHandlers('group.click'));
        $this->component->off('group.*', $handler1);
        $this->assertFalse($this->component->hasEventHandlers('group.click'));

        $this->component->on('category.*', $handler1);
        $this->component->on('category.*', $handler2);
        $this->component->on('category.*', $handler3);
        $this->assertTrue($this->component->hasEventHandlers('category.click'));
        $this->component->off('category.*', $handler3);
        $this->assertTrue($this->component->hasEventHandlers('category.click'));
        $this->component->off('category.*');
        $this->assertFalse($this->component->hasEventHandlers('category.click'));
    }

    /**
     * @depends testTrigger
     */
    public function testTriggerWildcard(): void
    {
        $this->component->on('cli*', [$this->component, 'myEventHandler']);
        $this->assertFalse($this->component->eventHandled);
        $this->assertNull($this->component->event);
        $this->component->raiseEvent();
        $this->assertTrue($this->component->eventHandled);
        $this->assertEquals('click', $this->component->event->name);
        $this->assertEquals($this->component, $this->component->event->sender);
        $this->assertFalse($this->component->event->handled);

        $eventRaised = false;
        $this->component->on('cli*', function ($event) use (&$eventRaised): void {
            $eventRaised = true;
        });
        $this->component->raiseEvent();
        $this->assertTrue($eventRaised);

        // raise event w/o parameters
        $eventRaised = false;
        $this->component->on('group.*', function ($event) use (&$eventRaised): void {
            $eventRaised = true;
        });
        $this->component->trigger('group.test');
        $this->assertTrue($eventRaised);
    }

    public function testHasEventHandlers(): void
    {
        $this->assertFalse($this->component->hasEventHandlers('click'));

        $this->component->on('click', static fn () => null);
        $this->assertTrue($this->component->hasEventHandlers('click'));

        $this->component->on('*', static fn () => null);
        $this->assertTrue($this->component->hasEventHandlers('some'));
    }

    public function testStopEvent(): void
    {
        $component = new NewComponent();
        $component->on('click', 'yiiunit\framework\base\globalEventHandler2');
        $component->on('click', [$this->component, 'myEventHandler']);
        $component->raiseEvent();
        $this->assertTrue($component->eventHandled);
        $this->assertFalse($this->component->eventHandled);
    }

    public function testAttachBehavior(): void
    {
        $component = new NewComponent();
        $this->assertFalse($component->hasProperty('p'));
        $this->assertFalse($component->behaviorCalled);
        $this->assertNull($component->getBehavior('a'));

        $behavior = new NewBehavior();
        $component->attachBehavior('a', $behavior);
        $this->assertSame($behavior, $component->getBehavior('a'));
        $this->assertTrue($component->hasProperty('p'));
        $component->test();
        $this->assertTrue($component->behaviorCalled);

        $this->assertSame($behavior, $component->detachBehavior('a'));
        $this->assertFalse($component->hasProperty('p'));
        try {
            $component->test();
            $this->fail('Expected exception ' . UnknownMethodException::class . " wasn't thrown");
        } catch (UnknownMethodException $e) {
            // Expected
        }

        $component = new NewComponent();
        // @phpstan-ignore property.notFound (Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
        $component->{'as b'} = ['class' => NewBehavior::class];
        $this->assertInstanceOf(NewBehavior::class, $component->getBehavior('b'));
        $this->assertTrue($component->hasProperty('p'));
        $component->test();
        $this->assertTrue($component->behaviorCalled);

        // @phpstan-ignore property.notFound (Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
        $component->{'as c'} = ['__class' => NewBehavior::class];
        $this->assertNotNull($component->getBehavior('c'));

        // @phpstan-ignore property.notFound (Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
        $component->{'as d'} = [
            '__class' => NewBehavior2::class,
            'class' => NewBehavior::class,
        ];
        $this->assertInstanceOf(NewBehavior2::class, $component->getBehavior('d'));

        // CVE-2024-4990
        try {
            // @phpstan-ignore property.notFound (Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
            $component->{'as e'} = [
                '__class' => 'NotExistsBehavior',
                'class' => NewBehavior::class,
            ];
            $this->fail('Expected exception ' . InvalidConfigException::class . " wasn't thrown");
        } catch (InvalidConfigException $e) {
            $this->assertSame('Class is not of type yii\base\Behavior or its subclasses', $e->getMessage());
        }

        $component = new NewComponent();
        // @phpstan-ignore property.notFound (Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
        $component->{'as f'} = function (): NewBehavior {
            return new NewBehavior();
        };
        $this->assertNotNull($component->getBehavior('f'));
    }

    public function testAttachBehaviors(): void
    {
        $component = new NewComponent();
        $this->assertNull($component->getBehavior('a'));
        $this->assertNull($component->getBehavior('b'));

        $behavior = new NewBehavior();

        $component->attachBehaviors([
            'a' => $behavior,
            'b' => $behavior,
        ]);

        $this->assertSame(['a' => $behavior, 'b' => $behavior], $component->getBehaviors());
    }

    public function testDetachBehavior(): void
    {
        $component = new NewComponent();
        $behavior = new NewBehavior();

        $component->attachBehavior('a', $behavior);
        $this->assertSame($behavior, $component->getBehavior('a'));

        $detachedBehavior = $component->detachBehavior('a');
        $this->assertSame($detachedBehavior, $behavior);
        $this->assertNull($component->getBehavior('a'));

        $detachedBehavior = $component->detachBehavior('z');
        $this->assertNull($detachedBehavior);
    }

    public function testDetachBehaviors(): void
    {
        $component = new NewComponent();
        $behavior = new NewBehavior();

        $component->attachBehavior('a', $behavior);
        $this->assertSame($behavior, $component->getBehavior('a'));
        $component->attachBehavior('b', $behavior);
        $this->assertSame($behavior, $component->getBehavior('b'));

        $component->detachBehaviors();
        $this->assertNull($component->getBehavior('a'));
        $this->assertNull($component->getBehavior('b'));
    }

    public function testSetReadOnlyProperty(): void
    {
        $this->expectException('\yii\base\InvalidCallException');
        $this->expectExceptionMessage('Setting read-only property: yiiunit\framework\base\NewComponent::object');
        $this->component->object = 'z';
    }

    public function testSetPropertyOfBehavior(): void
    {
        $this->assertNull($this->component->getBehavior('a'));

        $behavior = new NewBehavior();
        $this->component->attachBehaviors([
            'a' => $behavior,
        ]);
        $this->component->p = 'Yii is cool.';

        /** @var NewBehavior $aBehavior */
        $aBehavior = $this->component->getBehavior('a');
        $this->assertSame('Yii is cool.', $aBehavior->p);
    }

    public function testSettingBehaviorWithSetter(): void
    {
        $behaviorName = 'foo';
        $this->assertNull($this->component->getBehavior($behaviorName));
        $p = 'as ' . $behaviorName;
        // @phpstan-ignore property.notFound (Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
        $this->component->$p = __NAMESPACE__ . '\NewBehavior';
        $this->assertSame(__NAMESPACE__ . '\NewBehavior', get_class($this->component->getBehavior($behaviorName)));
    }

    public function testWriteOnlyProperty(): void
    {
        $this->expectException('\yii\base\InvalidCallException');
        $this->expectExceptionMessage('Getting write-only property: yiiunit\framework\base\NewComponent::writeOnly');

        // @phpstan-ignore expr.resultUnused (We intentionally read a write-only property to test that an exception is thrown)
        $this->component->writeOnly;
    }

    public function testSuccessfulMethodCheck(): void
    {
        $this->assertTrue($this->component->hasMethod('hasProperty'));
    }

    public function testTurningOffNonExistingBehavior(): void
    {
        $this->assertFalse($this->component->hasEventHandlers('foo'));
        $this->assertFalse($this->component->off('foo'));
    }

    public function testDetachNotAttachedHandler(): void
    {
        $obj = new NewComponent();

        $obj->on('test', [$this, 'handler']);
        $this->assertFalse($obj->off('test', [$this, 'handler2']), 'Trying to remove the handler that is not attached');
        $this->assertTrue($obj->off('test', [$this, 'handler']), 'Trying to remove the attached handler');
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/17223
     */
    public function testEventClosureDetachesItself(): void
    {
        $obj = require __DIR__ . '/stubs/AnonymousComponentClass.php';

        $obj->trigger('barEventOnce');
        $this->assertEquals(1, $obj->foo);
        $obj->trigger('barEventOnce');
        $this->assertEquals(1, $obj->foo);
    }

    public function testGetPropertyViaBehavior(): void
    {
        $this->component->attachBehavior('a', new NewBehavior());
        $this->component->p = 'behavior value';
        $this->assertSame('behavior value', $this->component->p);
    }

    public function testHasMethodViaBehavior(): void
    {
        $this->assertFalse($this->component->hasMethod('test'));
        $this->component->attachBehavior('a', new NewBehavior());
        $this->assertTrue($this->component->hasMethod('test'));
    }

    public function testHasMethodWithoutBehaviors(): void
    {
        $this->assertFalse($this->component->hasMethod('test', false));
        $this->assertTrue($this->component->hasMethod('raiseEvent', false));
    }

    public function testOnPrependPlainHandler(): void
    {
        $order = [];
        $this->component->on('click', function () use (&$order): void {
            $order[] = 'first';
        });
        $this->component->on('click', function () use (&$order): void {
            $order[] = 'prepended';
        }, null, false);

        $this->component->trigger('click');
        $this->assertSame(['prepended', 'first'], $order);
    }

    public function testOnPrependWildcardHandler(): void
    {
        $order = [];
        $this->component->on('click.*', function () use (&$order): void {
            $order[] = 'first';
        });
        $this->component->on('click.*', function () use (&$order): void {
            $order[] = 'prepended';
        }, null, false);

        $this->component->trigger('click.test');
        $this->assertSame(['prepended', 'first'], $order);
    }

    public function testSetBehaviorInstanceViaProperty(): void
    {
        $component = new NewComponent();
        $behavior = new NewBehavior();
        $p = 'as myBehavior';
        // @phpstan-ignore property.notFound (/ Since the property contains a space in its name, the error cannot be resolved using PHPDoc.)
        $component->$p = $behavior;
        $this->assertSame($behavior, $component->getBehavior('myBehavior'));
    }

    public function testBehaviorsDeclaredInMethod(): void
    {
        $component = new ComponentWithBehaviors();
        $component->ensureBehaviors();
        $behaviors = $component->getBehaviors();
        $this->assertCount(2, $behaviors);
        $this->assertInstanceOf(NewBehavior::class, $behaviors['named']);
        $this->assertInstanceOf(NewBehavior2::class, $behaviors[0]);
    }

    public function testAttachBehaviorReplacesExisting(): void
    {
        $behavior1 = new NewBehavior();
        $behavior2 = new NewBehavior();

        $this->component->attachBehavior('a', $behavior1);
        $this->assertSame($behavior1, $this->component->getBehavior('a'));

        $this->component->attachBehavior('a', $behavior2);
        $this->assertSame($behavior2, $this->component->getBehavior('a'));
    }

    /**
     * @dataProvider forwardingEventHandlerProvider
     *
     * @param string $property component property used to attach the handler through the `on` syntax.
     * @param mixed $handler forwarding-call handler that must be rejected.
     */
    public function testThrowInvalidConfigExceptionForForwardingEventHandler(string $property, $handler): void
    {
        $component = new NewComponent();

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'An event handler attached through the "on" syntax cannot reference "self", "static", or "parent".',
        );

        $component->{$property} = $handler;
    }

    public function testThrowInvalidConfigExceptionWhenWildcardForwardingHandlerTargetsAttachedBehavior(): void
    {
        ForwardingHandlerSentinel::$executed = false;

        $component = new NewComponent();

        // @phpstan-ignore property.notFound (since the property contains a space in its name)
        $component->{'as xxx'} = [
            '__class' => AttributeTypecastBehavior::class,
            '__construct()' => [
                [
                    'attributeTypes' => [
                        'typecastBeforeSave' => [ForwardingHandlerSentinel::class, 'boom'],
                    ],
                    'typecastBeforeSave' => 'payload',
                ],
            ],
        ];

        $this->assertInstanceOf(
            AttributeTypecastBehavior::class,
            $component->getBehavior('xxx'),
            'Legitimate behavior must still attach.',
        );

        try {
            // @phpstan-ignore property.notFound (since the property contains a space in its name)
            $component->{'on *'} = 'self::beforeSave';

            $this->fail('Expected exception ' . InvalidConfigException::class . " wasn't thrown");
        } catch (InvalidConfigException $e) {
            $this->assertSame(
                'An event handler attached through the "on" syntax cannot reference "self", "static", or "parent".',
                $e->getMessage(),
                'Message must name the rejected reference.',
            );
        }

        $component->trigger('xxx');

        $this->assertFalse(
            ForwardingHandlerSentinel::$executed,
            'Attacker callable must not run.',
        );
    }

    public function testEventHandlerWithGlobalFunctionStillAttaches(): void
    {
        $component = new NewComponent();

        // @phpstan-ignore property.notFound (since the property contains a space in its name)
        $component->{'on click'} = 'yiiunit\framework\base\globalEventHandler';

        $component->trigger('click');

        $this->assertTrue(
            $component->eventHandled,
            'Global function handler must fire.',
        );
    }

    public function testEventHandlerWithClosureStillAttaches(): void
    {
        $component = new NewComponent();

        $fired = false;

        // @phpstan-ignore property.notFound (since the property contains a space in its name)
        $component->{'on click'} = static function ($event) use (&$fired): void {
            $fired = true;
        };

        $component->trigger('click');

        $this->assertTrue(
            $fired,
            'Closure handler must fire.',
        );
    }

    public function testEventHandlerWithStaticMethodArrayStillAttaches(): void
    {
        $component = new NewComponent();

        // @phpstan-ignore property.notFound (since the property contains a space in its name)
        $component->{'on click'} = [ForwardingHandlerSentinel::class, 'markHandled'];

        $component->trigger('click');

        $this->assertTrue(
            $component->eventHandled,
            'Static-method array handler must fire.',
        );
    }

    public function testEventHandlerWithStaticMethodStringStillAttaches(): void
    {
        $component = new NewComponent();

        // @phpstan-ignore property.notFound (since the property contains a space in its name)
        $component->{'on click'} = ForwardingHandlerSentinel::class . '::markHandled';

        $component->trigger('click');

        $this->assertTrue(
            $component->eventHandled,
            'Static-method string handler must fire.',
        );
    }

    public function testEventHandlerWithObjectMethodStillAttaches(): void
    {
        $component = new NewComponent();

        $handlerObject = new ForwardingHandlerSentinel();

        // @phpstan-ignore property.notFound (since the property contains a space in its name)
        $component->{'on click'} = [$handlerObject, 'markHandledInstance'];

        $component->trigger('click');

        $this->assertTrue(
            $component->eventHandled,
            'Object-method handler must fire.',
        );
    }

    public function testWildcardEventHandlerWithLegitimateHandlerStillWorks(): void
    {
        $component = new NewComponent();

        // @phpstan-ignore property.notFound (since the property contains a space in its name)
        $component->{'on *'} = 'yiiunit\framework\base\globalEventHandler';

        $component->trigger('anyEvent');

        $this->assertTrue(
            $component->eventHandled,
            'Wildcard must still match any event.',
        );
    }

    public function testBehaviorAutoAttachedStringHandlerStillWorks(): void
    {
        $component = new NewComponent();

        $component->attachBehavior('stringHandler', new StringHandlerBehavior());
        $component->trigger('ping');

        $this->assertTrue(
            $component->eventHandled,
            'Behavior string handler must fire.',
        );
    }

    public static function forwardingEventHandlerProvider(): array
    {
        return [
            'leading-backslash self string' => ['on *', '\\self::beforeSave'],
            'mixed-case static string' => ['on *', 'Static::beforeSave'],
            'parent array, wildcard event' => ['on *', ['parent', 'beforeSave']],
            'parent string, wildcard event' => ['on *', 'parent::beforeSave'],
            'self array, named event' => ['on click', ['self', 'beforeSave']],
            'self array, wildcard event' => ['on *', ['self', 'beforeSave']],
            'self string, named event' => ['on click', 'self::beforeSave'],
            'self string, wildcard event' => ['on *', 'self::beforeSave'],
            'static array, wildcard event' => ['on *', ['static', 'beforeSave']],
            'static string, wildcard event' => ['on *', 'static::beforeSave'],
            'uppercase self string' => ['on *', 'SELF::beforeSave'],
            'whitespace-padded self string' => ['on *', ' self::beforeSave '],
        ];
    }
}

/**
 * @property mixed $Text
 * @property mixed $text
 * @property-read self $object
 * @property-read callable $execute
 * @property-read array<array-key, mixed> $items
 * @property-write mixed $writeOnly
 *
 * @mixin NewBehavior
 * We use `mixin` here to avoid PHPStan errors when testing `attachBehavior`.
 */
class NewComponent extends Component
{
    private $_object = null;
    private $_text = 'default';
    private $_items = [];
    public $content;

    public function getText()
    {
        return $this->_text;
    }

    public function setText($value): void
    {
        $this->_text = $value;
    }

    public function getObject()
    {
        if (!$this->_object) {
            $this->_object = new self();
            $this->_object->_text = 'object text';
        }

        return $this->_object;
    }

    public function getExecute()
    {
        return function ($param) {
            return $param * 2;
        };
    }

    public function getItems()
    {
        return $this->_items;
    }

    public $eventHandled = false;
    public $event;
    public $behaviorCalled = false;

    public function myEventHandler($event): void
    {
        $this->eventHandled = true;
        $this->event = $event;
    }

    public function raiseEvent(): void
    {
        $this->trigger('click', new Event());
    }

    public function setWriteOnly($value)
    {
    }
}

/**
 * @extends Behavior<NewComponent>
 * @property mixed $p2
 */
class NewBehavior extends Behavior
{
    public $p;
    private $p2;

    public function getP2()
    {
        return $this->p2;
    }

    public function setP2($value): void
    {
        $this->p2 = $value;
    }

    public function test()
    {
        $this->owner->behaviorCalled = true;

        return 2;
    }
}

class NewBehavior2 extends Behavior
{
}

class NewComponent2 extends Component
{
    public $a;
    public $b;
    public $c;

    public function __construct($b, $c)
    {
        $this->b = $b;
        $this->c = $c;
    }
}

class ComponentWithBehaviors extends Component
{
    public function behaviors()
    {
        return [
            'named' => NewBehavior::class,
            NewBehavior2::class,
        ];
    }
}
