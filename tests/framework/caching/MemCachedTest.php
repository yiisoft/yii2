<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\caching;

use yii\caching\MemCache;

/**
 * Class for testing memcached cache backend.
 * @group memcached
 * @group caching
 */
class MemCachedTest extends CacheTestCase
{
    private $_cacheInstance = null;

    /**
     * @return MemCache
     */
    protected function getCacheInstance()
    {
        if (!extension_loaded('memcached')) {
            $this->markTestSkipped('memcached not installed. Skipping.');
        }

        if (
            PHP_VERSION_ID >= 80100 && version_compare(phpversion('memcached'), '3.1.5', '<=')
        ) {
            $php_version = phpversion();
            $memcached_version = phpversion('memcached');
            $this->markTestSkipped("memcached version $memcached_version is not ready for PHP $php_version. Skipping.");
        }

        $memcachedHost = getenv('IS_LOCAL_TESTS') ? 'memcached' : '127.0.0.1';

        // check whether memcached is running and skip tests if not.
        if (!@stream_socket_client("$memcachedHost:11211", $errorNumber, $errorDescription, 0.5)) {
            $this->markTestSkipped('No memcached server running at ' . "$memcachedHost:11211" . ' : ' . $errorNumber . ' - ' . $errorDescription);
        }

        if ($this->_cacheInstance === null) {
            $this->_cacheInstance = new MemCache([
                'useMemcached' => true,
                'servers' => [
                    [
                        'host' => $memcachedHost,
                        'port' => 11211,
                    ],
                ],
            ]);
        }

        return $this->_cacheInstance;
    }

    /**
     * `Memcached::setMulti()` shortens integer keys to 32 bits on Windows, so larger keys have to be stored one by one.
     *
     * @see https://github.com/yiisoft/yii2/issues/17292
     */
    public function testMultiSetStoresLargeIntegerKeysOneByOne(): void
    {
        if (PHP_INT_SIZE < 8) {
            $this->markTestSkipped('Integer keys larger than 32 bits need 64-bit PHP.');
        }

        $cache = new class(['useMemcached' => true]) extends MemCache {
            public array $keys = [];

            public function init()
            {
                // no connection is needed
            }

            protected function setValue($key, $value, $duration)
            {
                $this->keys[] = $key;

                return true;
            }
        };
        $memcached = new class {
            public array $batches = [];

            public function setMulti($items, $expiration)
            {
                $this->batches[] = array_keys($items);

                return true;
            }
        };
        $this->setInaccessibleProperty($cache, '_cache', $memcached);

        $this->assertSame([], $cache->multiSet(['2147483647' => 'a', 'b' => 'b']));
        $this->assertSame([[2147483647, 'b']], $memcached->batches);
        $this->assertSame([], $cache->keys);

        $this->assertSame([], $cache->multiSet(['2147483648' => 'a', '11' => 'b']));
        $cache->keyPrefix = '-';
        $this->assertSame([], $cache->multiSet(['2147483649' => 'c']));
        $this->assertCount(1, $memcached->batches);
        $this->assertSame(['2147483648', '11', '-2147483649'], $cache->keys);
    }

    public function testExpire(): void
    {
        if (getenv('GITHUB_ACTIONS') == 'true') {
            $this->markTestSkipped('Can not reliably test memcached expiry on GitHub actions.');
        }
        parent::testExpire();
    }

    public function testExpireAdd(): void
    {
        if (getenv('GITHUB_ACTIONS') == 'true') {
            $this->markTestSkipped('Can not reliably test memcached expiry on GitHub actions.');
        }
        parent::testExpireAdd();
    }
}
