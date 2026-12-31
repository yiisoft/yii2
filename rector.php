<?php

use MSpirkov\Yii2\Rector\Rules\AddPropertyTagsRector;
use MSpirkov\Yii2\Rector\Rules\RemoveRedundantPropertyTagsRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessParamTagRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessReturnTagRector;
use Rector\DeadCode\Rector\Property\RemoveUselessVarTagRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertCompareOnCountableWithMethodToAssertCountRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertComparisonToSpecificMethodRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEmptyNullableObjectToAssertInstanceofRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEqualsToSameRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertFalseStrposToContainsRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertIssetToSpecificMethodRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertSameBoolNullToSpecificMethodRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertSameTrueFalseToAssertTrueFalseRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertTrueFalseToSpecificMethodRector;
use Rector\Php71\Rector\List_\ListToArrayDestructRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamTypeBasedOnPHPUnitDataProviderRector;
use yii\di\Container;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/build',
        __DIR__ . '/framework',
        __DIR__ . '/tests',
    ])
    ->withConfiguredRule(AddPropertyTagsRector::class, [
        'skippedClasses' => [
            // It’s a bit weird to set singletons via assignment instead of using `setSingleton`
            Container::class => ['singleton']
        ],
    ])
    ->withRules([
        RemoveRedundantPropertyTagsRector::class,
        RemoveUselessParamTagRector::class,
        RemoveUselessReturnTagRector::class,
        RemoveUselessVarTagRector::class,
        ListToArrayDestructRector::class,
        AddParamTypeBasedOnPHPUnitDataProviderRector::class,
        AssertEqualsToSameRector::class,
        AssertCompareOnCountableWithMethodToAssertCountRector::class,
        AssertTrueFalseToSpecificMethodRector::class,
        AssertIssetToSpecificMethodRector::class,
        AssertFalseStrposToContainsRector::class,
        AssertComparisonToSpecificMethodRector::class,
        AssertSameTrueFalseToAssertTrueFalseRector::class,
        AssertSameBoolNullToSpecificMethodRector::class,
        AssertEmptyNullableObjectToAssertInstanceofRector::class,
    ])
    ->withSkip([
        AddParamTypeBasedOnPHPUnitDataProviderRector::class => [
            // the expected byte sizes over 2 GB are floats on 32-bit PHP
            __DIR__ . '/tests/framework/requirements/YiiRequirementCheckerTest.php',
        ],
        RemoveUselessParamTagRector::class => [
            // the tags name the expected implementation of the interface
            __DIR__ . '/framework/db/conditions/InConditionBuilder.php',
            __DIR__ . '/framework/db/pgsql/ArrayExpressionBuilder.php',
        ],
        RemoveUselessVarTagRector::class => [
            // the tag adds the "sessionDb" property for PHPStan
            __DIR__ . '/tests/framework/web/session/AbstractDbSessionTest.php',
        ],
        AssertEmptyNullableObjectToAssertInstanceofRector::class => [
            // PHPStan does not see that the property is changed by the call before the assert
            __DIR__ . '/tests/framework/base/ControllerTest.php',
            __DIR__ . '/tests/framework/db/CommandTest.php',
            __DIR__ . '/tests/framework/db/ConnectionTest.php',
        ],
        AssertEqualsToSameRector::class => [
            // the driver changes the type of params bound by reference
            __DIR__ . '/tests/framework/db/mssql/CommandTest.php',
            // PHPStan does not see that the cookie is changed by the login before the assert
            __DIR__ . '/tests/framework/web/UserTest.php',
        ],
    ]);
