<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$header = '@link https://www.yiiframework.com/
@copyright Copyright (c) 2008 Yii Software LLC
@license https://www.yiiframework.com/license/';

$benchmarksFinder = (new Finder())
    ->in(__DIR__ . '/benchmarks')
    ->append([__DIR__ . '/tally.php']);

$buildFinder = (new Finder())
    ->in(__DIR__ . '/build')
    ->notPath([
        '#(^|/)views/#',
    ]);

$frameworkFinder = (new Finder())
    ->in(__DIR__ . '/framework')
    ->notPath([
        '#^messages(/|$)#',
        '#(^|/)views/#',
        '#^classes\.php$#',
        '#^helpers/mimeAliases\.php$#',
        '#^helpers/mimeExtensions\.php$#',
        '#^helpers/mimeTypes\.php$#',
        '#^requirements/requirements\.php$#',
    ]);

$testsFinder = (new Finder())
    ->in(__DIR__ . '/tests')
    ->notPath([
        '#^data(/|$)#',
        '#^runtime(/|$)#',
        '#(^|/)views/#',
        '#(^|/)stubs?/#',
        '#(^|/)mocks?/#',
        '#(^|/)enums/#',
    ]);

$finder = $benchmarksFinder
    ->append($buildFinder)
    ->append($frameworkFinder)
    ->append($testsFinder);

return (new Config())
    ->setFinder($finder)
    ->setRules([
        '@PSR2' => true,
        'no_unused_imports' => true,
        'phpdoc_scalar' => true,
        'header_comment' => [
            'comment_type' => 'PHPDoc',
            'header' => $header,
            'location' => 'after_declare_strict',
        ],
    ]);
