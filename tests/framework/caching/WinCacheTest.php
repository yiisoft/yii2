<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\caching;

use yii\caching\WinCache;

/**
 * Class for testing wincache backend.
 * @group wincache
 * @group caching
 */
class WinCacheTest extends CacheTestCase
{
    private $_cacheInstance = null;

    /**
     * @return WinCache
     */
    protected function getCacheInstance()
    {
        if (!extension_loaded('wincache')) {
            $this->markTestSkipped('Wincache not installed. Skipping.');
        }

        if (!ini_get('wincache.ucenabled')) {
            $this->markTestSkipped('Wincache user cache disabled. Skipping.');
        }

        if ($this->_cacheInstance === null) {
            $this->_cacheInstance = new WinCache();
        }

        return $this->_cacheInstance;
    }

    /**
     * WinCache shortens integer keys in arrays to 32 bits, so larger keys have to be stored one by one.
     *
     * @see https://github.com/yiisoft/yii2/issues/17292
     */
    public function testMultiSetAndMultiAddStoreLargeIntegerKeysOneByOne(): void
    {
        if (PHP_INT_SIZE < 8) {
            $this->markTestSkipped('Integer keys larger than 32 bits need 64-bit PHP.');
        }

        $cache = new class extends WinCache {
            public array $keys = [];

            protected function setValue($key, $value, $duration)
            {
                $this->keys[] = $key;

                return true;
            }

            protected function addValue($key, $value, $duration)
            {
                $this->keys[] = $key;
                trigger_error('function called with a key which already exists', E_USER_WARNING);

                return false;
            }
        };

        $this->assertSame([], $cache->multiSet(['2147483648' => 'a']));
        $this->assertSame([2147483648], $cache->multiAdd(['2147483648' => 'b']));
        $this->assertSame(['2147483648', '2147483648'], $cache->keys);
    }
}
