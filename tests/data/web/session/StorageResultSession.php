<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\web\session;

use yii\web\Session;

/**
 * Stub for {@see \yii\web\Session} whose storage handlers return configurable results, including results outside the
 * documented contract of {@see readSession()} and {@see gcSession()}.
 */
final class StorageResultSession extends Session
{
    /**
     * @var mixed result of {@see readSession()}.
     */
    public mixed $readResult = '';
    /**
     * @var mixed result of {@see gcSession()}.
     */
    public mixed $gcResult = 0;

    public function gcSession($maxLifetime)
    {
        return $this->gcResult;
    }

    public function readSession($id)
    {
        return $this->readResult;
    }
}
