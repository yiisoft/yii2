<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\captcha;

use yii\web\Session;

/**
 * In-memory session that stores CAPTCHA codes without starting a PHP session.
 */
final class CaptchaTestSession extends Session
{
    /**
     * @var array<int|string, mixed> session variables.
     */
    private array $_data = [];

    public function open()
    {
    }

    public function close()
    {
    }

    public function offsetGet($offset): mixed
    {
        return $this->_data[$offset] ?? null;
    }

    public function offsetSet($offset, $item): void
    {
        $this->_data[$offset] = $item;
    }

    public function offsetExists($offset): bool
    {
        return isset($this->_data[$offset]);
    }

    public function offsetUnset($offset): void
    {
        unset($this->_data[$offset]);
    }

    public function remove($key)
    {
        $value = $this->_data[$key] ?? null;

        unset($this->_data[$key]);

        return $value;
    }
}
