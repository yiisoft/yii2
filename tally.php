<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

use Tally\Configuration;

/*
 * Tally counts instructions, estimated cycles and memory under CodSpeed's Valgrind, so the numbers do not depend on the
 * speed of the machine. OPcache is enabled in shared memory and JIT disabled, as in a typical production setup.
 *
 * OPcache also caches files modified less than two seconds ago, because CI checks out the base commit right before
 * counting it, and a file cache configured in a local php.ini is turned off, because a script loaded from it counts
 * differently from one compiled in the same process.
 */
return Configuration::create()
    ->withPaths([__DIR__ . '/benchmarks/tally'])
    ->withIniEntries(
        [
            'memory_limit=512M',
            'opcache.enable_cli=1',
            'opcache.file_cache=',
            'opcache.file_cache_only=0',
            'opcache.file_update_protection=0',
            'opcache.jit=disable',
        ],
    );
