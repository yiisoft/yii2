<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\web\stubs;

use yii\base\Component;
use yii\web\IdentityInterface;
use yiiunit\framework\web\UserIdentity;

use function is_object;

/**
 * Identity that is found by a parsed token object, as authentication methods working with structured tokens do.
 *
 * Accepts the same IDs as {@see UserIdentity}, which cannot be extended here because its access token lookup is
 * declared to never return.
 */
final class TokenObjectIdentity extends Component implements IdentityInterface
{
    private int|string|null $id = null;

    public static function findIdentity($id): self|null
    {
        if (UserIdentity::findIdentity($id) === null) {
            return null;
        }

        $identity = new self();

        $identity->id = $id;

        return $identity;
    }

    public static function findIdentityByAccessToken($token, $type = null): self|null
    {
        return is_object($token) && isset($token->userId) ? self::findIdentity($token->userId) : null;
    }

    public function getId(): int|string|null
    {
        return $this->id;
    }

    public function getAuthKey(): string
    {
        return 'ABCD1234';
    }

    public function validateAuthKey($authKey): bool
    {
        return $authKey === 'ABCD1234';
    }
}
