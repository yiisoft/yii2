<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\base;

use PHPUnit\Framework\Attributes\Group;
use Yii;
use yii\base\ActionEvent;
use yii\base\InvalidConfigException;
use yii\base\InvalidRouteException;
use yii\base\Module;
use yiiunit\framework\base\stub\actions\LegacyDiscoverableAction;
use yiiunit\framework\base\stub\actions\post\ViewAction;
use yiiunit\framework\base\stub\actions\post\ViewDetailsAction;
use yiiunit\framework\base\stub\standalone\ActionTestService;
use yiiunit\TestCase;

use function class_exists;

/**
 * Unit tests for {@see \yii\base\Module} convention-based standalone action discovery via `Module::$actionNamespace`.
 *
 * Verifies the parallel between controllers and standalone actions: discovery is opt-in through `actionNamespace`,
 * supports hyphen and sub-namespace prefixes in routes, recurses through sub-modules, yields precedence to controllers
 * when both could match a route, and rejects classes with the `Action` suffix that are actually `Controller` subclasses.
 *
 * @author Wilmer Arambula <terabytesoftw@gmail.com>
 * @since 22.0
 */
#[Group('base')]
final class ModuleActionNamespaceTest extends TestCase
{
    private const string FIXTURE_NAMESPACE = 'yiiunit\\framework\\base\\stub\\actions';
    private const string USECASE_NAMESPACE = 'yiiunit\\framework\\base\\stub\\usecase';

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockApplication();
    }

    public function testActionNamespaceIsNullWhenNotConfigured(): void
    {
        $module = new Module(
            'mymod',
            null,
            ['controllerNamespace' => self::FIXTURE_NAMESPACE],
        );

        self::assertNull(
            $module->actionNamespace,
            "Discovery must stay disabled instead of inheriting 'controllerNamespace'.",
        );
    }

    public function testActionNamespaceHonorsExplicitConfiguration(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::USECASE_NAMESPACE,
            ],
        );

        self::assertSame(
            self::USECASE_NAMESPACE,
            $module->actionNamespace,
            "Explicitly configured 'actionNamespace' must override the default.",
        );
    }

    public function testStandaloneActionResolvedByConvention(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $result = $module->runAction('post/index');

        self::assertSame(
            'post-index',
            $result,
            "Convention should resolve route to '<ns>\\post\\IndexAction'.",
        );
    }

    public function testStandaloneActionResolvedWithHyphenInSegment(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $result = $module->runAction('post/view-details');

        self::assertSame(
            'view-details',
            $result,
            'Hyphenated last segment must resolve to CamelCased class name.',
        );
    }

    public function testStandaloneActionResolvedWithSubNamespacePrefix(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $result = $module->runAction('admin/posts/view');

        self::assertSame(
            'admin-posts-view',
            $result,
            'Multi-segment route must traverse sub-namespaces.',
        );
    }

    public function testActionNamespaceOverrideRoutesToCustomRoot(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::USECASE_NAMESPACE,
            ],
        );

        $result = $module->runAction('orders/create');

        self::assertSame(
            'usecase-orders-create',
            $result,
            "Custom 'actionNamespace' must root standalone-action lookup outside 'controllerNamespace'.",
        );
    }

    public function testStandaloneActionRecursesIntoSubModule(): void
    {
        $parent = new Module(
            'parent',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $parent->setModule(
            'admin',
            [
                'class' => Module::class,
                'controllerNamespace' => self::FIXTURE_NAMESPACE . '\\admin',
                'actionNamespace' => self::FIXTURE_NAMESPACE . '\\admin',
            ],
        );

        $result = $parent->runAction('admin/posts/view');

        self::assertSame(
            'admin-posts-view',
            $result,
            'Sub-module must resolve standalone action through recursion.',
        );
    }

    public function testDiscoveredActionIdIsLastRouteSegment(): void
    {
        $module = new Module(
            'mymod',
            Yii::$app,
            ['actionNamespace' => self::FIXTURE_NAMESPACE],
        );

        $module->runAction('post/view-details');

        self::assertSame(
            'view-details',
            Yii::$app->requestedAction?->id,
            'ID must exclude the sub-namespace segments of the route.',
        );
    }

    public function testDiscoveredActionUniqueIdIsFullRouteIncludingModule(): void
    {
        $parent = new Module(
            'parent',
            Yii::$app,
        );

        $parent->setModule(
            'admin',
            [
                'class' => Module::class,
                'actionNamespace' => self::FIXTURE_NAMESPACE . '\\admin',
            ],
        );

        $parent->runAction('admin/posts/view');

        self::assertSame(
            'parent/admin/posts/view',
            Yii::$app->requestedAction?->getUniqueId(),
            'Unique ID must combine the owning module ID with the full relative route.',
        );
    }

    public function testSubModuleBeforeActionRunsForDiscoveredStandaloneAction(): void
    {
        $parent = new Module(
            'parent',
            Yii::$app,
        );

        $parent->setModule(
            'admin',
            [
                'class' => Module::class,
                'actionNamespace' => self::FIXTURE_NAMESPACE . '\\admin',
            ],
        );

        $events = [];

        foreach (['parent' => $parent, 'child' => $parent->getModule('admin')] as $name => $module) {
            $module->on(
                Module::EVENT_BEFORE_ACTION,
                static function () use (&$events, $name): void {
                    $events[] = "{$name}-before";
                },
            );
            $module->on(
                Module::EVENT_AFTER_ACTION,
                static function () use (&$events, $name): void {
                    $events[] = "{$name}-after";
                },
            );
        }

        $result = $parent->runAction('admin/posts/view');

        self::assertSame(
            'admin-posts-view',
            $result,
            'Action result must pass through the module chain.',
        );
        self::assertSame(
            ['parent-before', 'child-before', 'child-after', 'parent-after'],
            $events,
            'Owning sub-module must join the chain after its parent and leave it first.',
        );
    }

    public function testSubModuleBeforeActionCancelsDiscoveredStandaloneAction(): void
    {
        $parent = new Module(
            'parent',
            Yii::$app,
        );

        $parent->setModule(
            'admin',
            [
                'class' => Module::class,
                'actionNamespace' => self::FIXTURE_NAMESPACE . '\\admin',
            ],
        );

        $parent->getModule('admin')->on(
            Module::EVENT_BEFORE_ACTION,
            static function (ActionEvent $event): void {
                $event->isValid = false;
            },
        );

        $result = $parent->runAction('admin/posts/view');

        self::assertNull(
            $result,
            "Sub-module veto must yield 'null'.",
        );
        self::assertNull(
            Yii::$app->requestedParams,
            'Canceled action must not bind parameters.',
        );
    }

    public function testNestedSubModulesFireEventsOuterToInnerForDiscoveredStandaloneAction(): void
    {
        $parent = new Module(
            'parent',
            Yii::$app,
        );
        $child = new Module(
            'admin',
            $parent,
        );
        $grandchild = new Module(
            'posts',
            $child,
            ['actionNamespace' => self::FIXTURE_NAMESPACE . '\\admin\\posts'],
        );

        $parent->setModule('admin', $child);
        $child->setModule('posts', $grandchild);

        $events = [];

        foreach (['parent' => $parent, 'child' => $child, 'grandchild' => $grandchild] as $name => $module) {
            $module->on(
                Module::EVENT_BEFORE_ACTION,
                static function () use (&$events, $name): void {
                    $events[] = "{$name}-before";
                },
            );
            $module->on(
                Module::EVENT_AFTER_ACTION,
                static function () use (&$events, $name): void {
                    $events[] = "{$name}-after";
                },
            );
        }

        $parent->runAction('admin/posts/view');

        self::assertSame(
            ['parent-before', 'child-before', 'grandchild-before', 'grandchild-after', 'child-after', 'parent-after'],
            $events,
            'Order: outermost first before the action, innermost first after it.',
        );
    }

    public function testStandaloneActionRejectsControllerSubclass(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $this->expectException(InvalidRouteException::class);

        $module->runAction('sub/foo');
    }

    public function testThrowInvalidConfigExceptionWhenControllerActionAndStandaloneActionShadow(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'Route "mymod/post/view" matches both a controller action and a standalone Action class. '
            . 'Remove one to disambiguate.',
        );

        $module->runAction('post/view');
    }

    public function testThrowInvalidRouteExceptionWhenLastSegmentCaseVariantMatchesLoadedAction(): void
    {
        $module = new Module(
            'mymod',
            null,
            ['actionNamespace' => self::FIXTURE_NAMESPACE],
        );

        self::assertTrue(
            class_exists(ViewDetailsAction::class),
            'Canonical class must be loaded before the variant is dispatched.',
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "mymod/post/viewdetails".',
        );

        $module->runAction('post/viewdetails');
    }

    public function testThrowInvalidRouteExceptionWhenHyphenVariantMatchesLoadedAction(): void
    {
        $module = new Module(
            'mymod',
            null,
            ['actionNamespace' => self::FIXTURE_NAMESPACE],
        );

        self::assertTrue(
            class_exists(ViewDetailsAction::class),
            'Canonical class must be loaded before the variant is dispatched.',
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "mymod/post/v-iewdetails".',
        );

        $module->runAction('post/v-iewdetails');
    }

    public function testThrowInvalidRouteExceptionWhenPrefixCaseVariantMatchesLoadedAction(): void
    {
        $module = new Module(
            'mymod',
            null,
            ['actionNamespace' => self::FIXTURE_NAMESPACE],
        );

        self::assertTrue(
            class_exists(ViewDetailsAction::class),
            'Canonical class must be loaded before the variant is dispatched.',
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "mymod/POST/view-details".',
        );

        $module->runAction('POST/view-details');
    }

    public function testThrowInvalidRouteExceptionWhenPrefixCaseVariantMatchesShadowedRoute(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        self::assertTrue(
            class_exists(ViewAction::class),
            'Canonical class must be loaded before the variant is dispatched.',
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "mymod/POST/view".',
        );

        $module->runAction('POST/view');
    }

    public function testThrowInvalidRouteExceptionWhenConventionClassIsAbstract(): void
    {
        $module = new Module(
            'mymod',
            null,
            ['actionNamespace' => self::FIXTURE_NAMESPACE],
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "mymod/post/base".',
        );

        $module->runAction('post/base');
    }

    public function testControllerActionRunsWhenConventionClassIsAbstract(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        self::assertSame(
            'controller-base',
            $module->runAction('post/base'),
            'Abstract class must not count as a shadowing standalone action.',
        );
    }

    public function testThrowInvalidRouteExceptionWhenNoControllerNorActionMatches(): void
    {
        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "mymod/does-not-exist".',
        );

        $module->runAction('does-not-exist');
    }

    public function testThrowInvalidRouteExceptionWhenActionNamespaceIsNotConfigured(): void
    {
        $module = new Module(
            'mymod',
            null,
            ['controllerNamespace' => self::FIXTURE_NAMESPACE],
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "mymod/admin/posts/view".',
        );

        $module->runAction('admin/posts/view');
    }

    public function testApplicationAndModuleAgreeOnActionNamespaceDefault(): void
    {
        $this->mockWebApplication(['controllerNamespace' => self::FIXTURE_NAMESPACE]);

        $module = new Module(
            'mymod',
            null,
            ['controllerNamespace' => self::FIXTURE_NAMESPACE],
        );

        self::assertSame(
            $module->actionNamespace,
            Yii::$app->actionNamespace,
            'Application and module must share the unconfigured value.',
        );
    }

    public function testThrowInvalidRouteExceptionWhenApplicationActionNamespaceIsNotConfigured(): void
    {
        $this->mockWebApplication(['controllerNamespace' => self::FIXTURE_NAMESPACE]);

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "admin/posts/view".',
        );

        Yii::$app->runAction('admin/posts/view');
    }

    public function testThrowInvalidRouteExceptionWhenSubModuleHostsActionClassWithoutOptIn(): void
    {
        $parent = new Module(
            'parent',
            Yii::$app,
            ['actionNamespace' => self::FIXTURE_NAMESPACE],
        );

        $parent->setModule(
            'admin',
            [
                'class' => Module::class,
                'controllerNamespace' => 'yiiunit\\framework\\base\\stub\\controller',
            ],
        );

        self::assertSame(
            'external',
            $parent->runAction('admin/mapped-action/external'),
            'Action class must stay reachable through its hosting controller.',
        );

        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(
            'Unable to resolve the request "parent/admin/external".',
        );

        $parent->runAction('admin/external');
    }

    public function testLegacyConstructorActionDiscoveredByNamespaceReceivesNullIdFromDispatcher(): void
    {
        $module = new Module(
            'mymod',
            Yii::$app,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $result = $module->runAction('legacy-discoverable');

        $action = Yii::$app->requestedAction;

        self::assertSame(
            'legacy-discoverable',
            $result,
            'Legacy-shaped action discovered by namespace must execute through the same dispatch path.',
        );
        self::assertInstanceOf(
            LegacyDiscoverableAction::class,
            $action,
            'Resolved action must be the legacy stub.',
        );
        self::assertNull(
            $action->idSeenInConstructor,
            "ID must be 'null' during construction.",
        );
    }

    public function testLegacyConstructorActionDiscoveredByNamespaceObservesNullIdInInit(): void
    {
        $module = new Module(
            'mymod',
            Yii::$app,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $module->runAction('legacy-discoverable');
        $action = Yii::$app->requestedAction;

        self::assertInstanceOf(
            LegacyDiscoverableAction::class,
            $action,
            'Resolved action must be the legacy stub.',
        );
        self::assertNull(
            $action->idSeenInInit,
            "Identity must be 'null' during 'init'.",
        );
        self::assertSame(
            'legacy-discoverable',
            $action->id,
            'Dispatcher must assign the route ID post-construction.',
        );
        self::assertSame(
            'mymod/legacy-discoverable',
            $action->getUniqueId(),
            'Unique ID must combine the module ID and the discovered route segment.',
        );
    }

    public function testStandaloneActionWithPromotedConstructorResolvedByConvention(): void
    {
        Yii::$container->setSingleton(ActionTestService::class, ActionTestService::class);

        $module = new Module(
            'mymod',
            null,
            [
                'controllerNamespace' => self::FIXTURE_NAMESPACE,
                'actionNamespace' => self::FIXTURE_NAMESPACE,
            ],
        );

        $result = $module->runAction('health');

        Yii::$container->clear(ActionTestService::class);

        self::assertSame(
            'health-svc',
            $result,
            'Convention-based action with promoted constructor must receive its dependency through the DI container.',
        );
    }
}
