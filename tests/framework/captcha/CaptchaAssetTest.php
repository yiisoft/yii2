<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\captcha;

use PHPUnit\Framework\Attributes\Group;
use Yii;
use yii\captcha\CaptchaAsset;
use yii\web\AssetBundle;
use yii\web\AssetManager;
use yii\web\JqueryAsset;
use yii\web\View;
use yii\web\YiiAsset;
use yiiunit\TestCase;

/**
 * Unit tests for {@see CaptchaAsset} registration.
 */
#[Group('captcha')]
final class CaptchaAssetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mockWebApplication();
    }

    public function testRegisterAddsToAssetBundles(): void
    {
        $view = $this->getView();

        self::assertInstanceOf(
            AssetBundle::class,
            CaptchaAsset::register($view),
            'Registration must return the bundle instance.',
        );
        self::assertArrayHasKey(
            CaptchaAsset::class,
            $view->assetBundles,
            'Bundle must be registered in the view.',
        );
    }

    public function testRegisterIncludesDependency(): void
    {
        $view = $this->getView();

        CaptchaAsset::register($view);

        self::assertArrayHasKey(
            YiiAsset::class,
            $view->assetBundles,
            'Dependency bundle must be registered in the view.',
        );
    }

    private function getView(): View
    {
        $view = new View();
        $assetDir = Yii::getAlias('@runtime/assets');

        if (!is_dir($assetDir)) {
            mkdir($assetDir, 0777, true);
        }

        $view->setAssetManager(
            new AssetManager(
                [
                    'basePath' => $assetDir,
                    'baseUrl' => '/assets',
                    'bundles' => [
                        JqueryAsset::class => [
                            'sourcePath' => null,
                            'basePath' => null,
                            'baseUrl' => '',
                            'js' => [],
                        ],
                    ],
                ],
            ),
        );

        return $view;
    }
}
