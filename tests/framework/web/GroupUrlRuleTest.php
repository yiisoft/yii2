<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\web;

use yii\web\GroupUrlRule;
use yii\web\Request;
use yii\web\UrlManager;
use yii\web\UrlRule;
use yiiunit\TestCase;

/**
 * @group web
 */
class GroupUrlRuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication();
    }

    public function testCreateUrl(): void
    {
        $manager = new UrlManager(['cache' => null]);
        $suites = $this->getTestsForCreateUrl();
        foreach ($suites as $i => $suite) {
            [$name, $config, $tests] = $suite;
            $rule = new GroupUrlRule($config);
            foreach ($tests as $j => $test) {
                [$route, $params, $expected, $status] = $test;
                $url = $rule->createUrl($manager, $route, $params);
                $this->assertEquals($expected, $url, "Test#$i-$j: $name");
                $this->assertSame($status, $rule->getCreateUrlStatus(), "Test#$i-$j: $name");
            }
        }
    }

    public function testParseRequest(): void
    {
        $manager = new UrlManager(['cache' => null]);
        $request = new Request(['hostInfo' => 'http://en.example.com']);
        $suites = $this->getTestsForParseRequest();
        foreach ($suites as $i => $suite) {
            [$name, $config, $tests] = $suite;
            $rule = new GroupUrlRule($config);
            foreach ($tests as $j => $test) {
                $request->pathInfo = $test[0];
                $route = $test[1];
                $params = $test[2] ?? [];
                $result = $rule->parseRequest($manager, $request);
                if ($route === false) {
                    $this->assertFalse($result, "Test#$i-$j: $name");
                } else {
                    $this->assertEquals([$route, $params], $result, "Test#$i-$j: $name");
                }
            }
        }
    }

    public function testParseVerb(): void
    {
        $config = [
            'prefix' => 'admin',
            'rules' => [
                'login' => 'user/login'
            ],
        ];
        $rules = new GroupUrlRule($config);
        $this->assertInstanceOf(UrlRule::class, $rules->rules[0]);
        $this->assertNull($rules->rules[0]->verb);

        $config = [
            'prefix' => 'admin',
            'rules' => [
                'login' => ['route' => 'user/login', 'pattern' => 'login', 'verb' => 'POST'],
            ],
        ];
        $rules = new GroupUrlRule($config);
        $this->assertInstanceOf(UrlRule::class, $rules->rules[0]);
        $this->assertCount(1, $rules->rules[0]->verb);
        $this->assertContains('POST', $rules->rules[0]->verb);
        $this->assertEquals('admin/user/login', $rules->rules[0]->route);

        $config = [
            'prefix' => 'admin',
            'rules' => [
                'POST login' => 'user/login'
            ],
        ];
        $rules = new GroupUrlRule($config);
        $this->assertInstanceOf(UrlRule::class, $rules->rules[0]);
        $this->assertCount(1, $rules->rules[0]->verb);
        $this->assertContains('POST', $rules->rules[0]->verb);
        $this->assertEquals('admin/user/login', $rules->rules[0]->route);

        $config = [
            'prefix' => 'admin',
            'rules' => [
                'POST,GET login' => 'user/login'
            ],
        ];
        $rules = new GroupUrlRule($config);
        $this->assertInstanceOf(UrlRule::class, $rules->rules[0]);
        $this->assertCount(2, $rules->rules[0]->verb);
        $this->assertContains('POST', $rules->rules[0]->verb);
        $this->assertContains('GET', $rules->rules[0]->verb);
        $this->assertEquals('admin/user/login', $rules->rules[0]->route);
    }

    protected function getTestsForCreateUrl()
    {
        // structure of each test
        //   message for the test
        //   config for the URL rule
        //   list of inputs and outputs
        //     route
        //     params
        //     expected output
        //     expected getCreateUrlStatus() result
        return [
            [
                'no prefix',
                [
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['user/login', [], 'login', UrlRule::CREATE_STATUS_SUCCESS],
                    ['user/logout', [], 'logout', UrlRule::CREATE_STATUS_SUCCESS],
                    ['user/create', [], false, UrlRule::CREATE_STATUS_ROUTE_MISMATCH],
                ],
            ],
            [
                'prefix only',
                [
                    'prefix' => 'admin',
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['admin/user/login', [], 'admin/login', UrlRule::CREATE_STATUS_SUCCESS],
                    ['admin/user/logout', [], 'admin/logout', UrlRule::CREATE_STATUS_SUCCESS],
                    ['user/create', [], false, UrlRule::CREATE_STATUS_ROUTE_MISMATCH],
                ],
            ],
            [
                'prefix and routePrefix different',
                [
                    'prefix' => '_',
                    'routePrefix' => 'admin',
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['admin/user/login', [], '_/login', UrlRule::CREATE_STATUS_SUCCESS],
                    ['admin/user/logout', [], '_/logout', UrlRule::CREATE_STATUS_SUCCESS],
                    ['user/create', [], false, UrlRule::CREATE_STATUS_ROUTE_MISMATCH],
                ],
            ],
            [
                'ruleConfig with suffix',
                [
                    'prefix' => '_',
                    'routePrefix' => 'admin',
                    'ruleConfig' => [
                        'suffix' => '.html',
                        'class' => 'yii\\web\\UrlRule',
                    ],
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['admin/user/login', [], '_/login.html', UrlRule::CREATE_STATUS_SUCCESS],
                    ['admin/user/logout', [], '_/logout.html', UrlRule::CREATE_STATUS_SUCCESS],
                    ['user/create', [], false, UrlRule::CREATE_STATUS_ROUTE_MISMATCH],
                ],
            ],
            [
                'createStatus for failed statuses',
                [
                    'prefix' => '_',
                    'routePrefix' => 'admin',
                    'ruleConfig' => [
                        'suffix' => '.html',
                        'class' => 'yii\web\UrlRule',
                    ],
                    'rules' => [
                        'login' => 'user/login',
                        [
                            'pattern' => 'logout',
                            'route' => 'user/logout',
                            'mode' => UrlRule::PARSING_ONLY,
                        ],
                        [
                            'pattern' => 'logout/<token:\w+>',
                            'route' => 'user/logout',
                        ],
                    ],
                ],
                [
                    [
                        'admin/user/logout', [], false,
                        UrlRule::CREATE_STATUS_PARSING_ONLY | UrlRule::CREATE_STATUS_ROUTE_MISMATCH | UrlRule::CREATE_STATUS_PARAMS_MISMATCH,
                    ],
                ],
            ],
            // https://github.com/yiisoft/yii2/issues/10231
            [
                'nested REST rule with its own prefix',
                [
                    'prefix' => 'admin',
                    'rules' => [
                        ['class' => 'yii\rest\UrlRule', 'prefix' => 'admin', 'controller' => ['posts' => 'admin/post']],
                        'login' => 'user/login',
                    ],
                ],
                [
                    ['admin/post/index', [], 'admin/posts', UrlRule::CREATE_STATUS_SUCCESS],
                    ['admin/post/view', ['id' => 5], 'admin/posts/5', UrlRule::CREATE_STATUS_SUCCESS],
                    ['admin/user/login', [], 'admin/login', UrlRule::CREATE_STATUS_SUCCESS],
                    ['post/index', [], false, UrlRule::CREATE_STATUS_ROUTE_MISMATCH],
                ],
            ],
            [
                'nested group rule with its own prefix',
                [
                    'prefix' => 'admin',
                    'rules' => [
                        [
                            'class' => 'yii\web\GroupUrlRule',
                            'prefix' => 'admin/shop',
                            'rules' => ['orders' => 'order/index'],
                        ],
                        'login' => 'user/login',
                    ],
                ],
                [
                    ['admin/shop/order/index', [], 'admin/shop/orders', UrlRule::CREATE_STATUS_SUCCESS],
                    ['admin/user/login', [], 'admin/login', UrlRule::CREATE_STATUS_SUCCESS],
                    ['shop/order/index', [], false, UrlRule::CREATE_STATUS_ROUTE_MISMATCH],
                ],
            ],
        ];
    }

    protected function getTestsForParseRequest()
    {
        // structure of each test
        //   message for the test
        //   config for the URL rule
        //   list of inputs and outputs
        //     pathInfo
        //     expected route, or false if the rule doesn't apply
        //     expected params, or not set if empty
        return [
            [
                'no prefix',
                [
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['login', 'user/login'],
                    ['logout', 'user/logout'],
                    ['create', false],
                ],
            ],
            [
                'slash prefix',
                [
                    'prefix' => '/',
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['login', 'user/login'],
                    ['logout', 'user/logout'],
                    ['create', false],
                ],
            ],
            [
                'prefix only',
                [
                    'prefix' => 'admin',
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['admin/login', 'admin/user/login'],
                    ['admin/logout', 'admin/user/logout'],
                    ['admin/create', false],
                    ['create', false],
                ],
            ],
            [
                'prefix and routePrefix different',
                [
                    'prefix' => '_',
                    'routePrefix' => 'admin',
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['_/login', 'admin/user/login'],
                    ['_/logout', 'admin/user/logout'],
                    ['_/create', false],
                    ['create', false],
                ],
            ],
            [
                'ruleConfig with suffix',
                [
                    'prefix' => '_',
                    'routePrefix' => 'admin',
                    'ruleConfig' => [
                        'suffix' => '.html',
                        'class' => 'yii\\web\\UrlRule',
                    ],
                    'rules' => [
                        'login' => 'user/login',
                        'logout' => 'user/logout',
                    ],
                ],
                [
                    ['_/login.html', 'admin/user/login'],
                    ['_/logout.html', 'admin/user/logout'],
                    ['_/logout', false],
                    ['_/create.html', false],
                ],
            ],
            // https://github.com/yiisoft/yii2/issues/10231
            [
                'nested REST rule with its own prefix',
                [
                    'prefix' => 'admin',
                    'rules' => [
                        ['class' => 'yii\rest\UrlRule', 'prefix' => 'admin', 'controller' => ['posts' => 'admin/post']],
                        'login' => 'user/login',
                    ],
                ],
                [
                    ['admin/posts', 'admin/post/index'],
                    ['admin/posts/5', 'admin/post/view', ['id' => 5]],
                    ['admin/login', 'admin/user/login'],
                    ['admin/create', false],
                    ['posts', false],
                ],
            ],
            [
                'nested group rule with its own prefix',
                [
                    'prefix' => 'admin',
                    'rules' => [
                        [
                            'class' => 'yii\web\GroupUrlRule',
                            'prefix' => 'admin/shop',
                            'rules' => ['orders' => 'order/index'],
                        ],
                        'login' => 'user/login',
                    ],
                ],
                [
                    ['admin/shop/orders', 'admin/shop/order/index'],
                    ['admin/login', 'admin/user/login'],
                    ['admin/orders', false],
                    ['shop/orders', false],
                ],
            ],
        ];
    }
}
