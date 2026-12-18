<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\controllers;

use yii\captcha\CaptchaAction;
use yii\web\Controller;

/**
 * Controller exposing a CAPTCHA action with the fixed verification code `testme`.
 */
final class CaptchaController extends Controller
{
    public function actions(): array
    {
        return [
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => 'testme',
            ],
        ];
    }
}
