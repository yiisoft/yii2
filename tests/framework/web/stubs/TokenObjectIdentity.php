<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\web\stubs;

use yiiunit\framework\web\UserIdentity;

use function is_object;

/**
 * Identity that is found by a parsed token object, as authentication methods working with structured tokens do.
 */
class TokenObjectIdentity extends UserIdentity
{
    public static function findIdentityByAccessToken($token, $type = null)
    {
        return is_object($token) && isset($token->userId) ? static::findIdentity($token->userId) : null;
    }
}
