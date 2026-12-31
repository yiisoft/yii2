<?php

use MSpirkov\Yii2\Rector\Rules\AddPropertyTagsRector;
use MSpirkov\Yii2\Rector\Rules\RemoveRedundantPropertyTagsRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessParamTagRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessReturnTagRector;
use Rector\DeadCode\Rector\Property\RemoveUselessVarTagRector;
use Rector\Php71\Rector\List_\ListToArrayDestructRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamTypeBasedOnPHPUnitDataProviderRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeFromAssertInstanceOfRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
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
        AddClosureVoidReturnTypeWhereNoReturnRector::class,
        ClosureReturnTypeRector::class,
        ClosureReturnTypeFromAssertInstanceOfRector::class,
        AddArrowFunctionReturnTypeRector::class,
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
        ClosureReturnTypeRector::class => [
            // the source of the closure is compared with the exported one
            __DIR__ . '/tests/framework/helpers/VarDumperTest.php',
        ],
    ]);
