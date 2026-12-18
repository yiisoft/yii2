<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\base;

/**
 * Behavior that maps an event to a string handler method.
 *
 * Confirms that behavior-attached string handlers, which are converted to `[$behavior, 'method']` by
 * {@see \yii\base\Behavior::attach()}, are not rejected by the `Component::__set()` event-handler guard.
 */
class StringHandlerBehavior extends \yii\base\Behavior
{
    public function events()
    {
        return ['ping' => 'handlePing'];
    }

    public function handlePing($event): void
    {
        $event->sender->eventHandled = true;
    }
}
