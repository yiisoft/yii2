<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\base;

/**
 * Sentinel callable target for `Component` event-handler guard tests.
 *
 * Records invocation in [[$executed]] so a test can assert that a maliciously crafted callable never runs, and exposes
 * benign static and instance handlers for the legitimate-handler test cases.
 */
class ForwardingHandlerSentinel
{
    public static $executed = false;

    public static function boom($command): void
    {
        self::$executed = true;
    }

    public static function markHandled($event): void
    {
        $event->sender->eventHandled = true;
    }

    public function markHandledInstance($event): void
    {
        $event->sender->eventHandled = true;
    }
}
