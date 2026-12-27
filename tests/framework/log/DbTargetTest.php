<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\log;

use yii\console\Application;
use yii\console\Controller;
use yii\base\InvalidParamException;
use yii\db\Exception;
use yii\base\InvalidConfigException;
use Yii;
use yii\db\Connection;
use yii\db\Query;
use yii\log\DbTarget;
use yii\log\Logger;
use yii\log\Target;
use yiiunit\framework\console\controllers\EchoMigrateController;
use yiiunit\TestCase;

/**
 * @group db
 * @group log
 */
abstract class DbTargetTest extends TestCase
{
    protected static $database;
    protected static $driverName = 'mysql';

    /**
     * @var Connection|null
     */
    protected static $db;

    protected static $logTable = '{{%log}}';

    protected static function runConsoleAction($route, $params = [])
    {
        if (Yii::$app === null) {
            new Application([
                'id' => 'Migrator',
                'basePath' => '@yiiunit',
                'controllerMap' => [
                    'migrate' => EchoMigrateController::class,
                ],
                'components' => [
                    'db' => static::getConnection(),
                    'log' => [
                        'targets' => [
                            'db' => [
                                'class' => 'yii\log\DbTarget',
                                'levels' => ['warning'],
                                'logTable' => self::$logTable,
                            ],
                        ],
                    ],
                ],
            ]);
        }

        ob_start();
        $result = Yii::$app->runAction($route, $params);
        echo 'Result is ' . $result;
        if ($result !== Controller::EXIT_CODE_NORMAL) {
            ob_end_flush();
        } else {
            ob_end_clean();
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $databases = static::getParam('databases');
        static::$database = $databases[static::$driverName];
        $pdo_database = 'pdo_' . static::$driverName;

        if (!extension_loaded('pdo') || !extension_loaded($pdo_database)) {
            static::markTestSkipped('pdo and ' . $pdo_database . ' extension are required.');
        }

        static::runConsoleAction('migrate/up', ['migrationPath' => '@yii/log/migrations/', 'interactive' => false]);
    }

    protected function tearDown(): void
    {
        self::getConnection()->createCommand()->truncateTable(self::$logTable)->execute();
        static::runConsoleAction('migrate/down', ['migrationPath' => '@yii/log/migrations/', 'interactive' => false]);
        if (static::$db) {
            static::$db->close();
        }
        parent::tearDown();
    }

    /**
     * @throws InvalidParamException
     * @throws Exception
     * @throws InvalidConfigException
     * @return Connection
     */
    public static function getConnection()
    {
        if (static::$db == null) {
            $db = new Connection();
            $db->dsn = static::$database['dsn'];
            if (isset(static::$database['username'])) {
                $db->username = static::$database['username'];
                $db->password = static::$database['password'];
            }
            if (isset(static::$database['attributes'])) {
                $db->attributes = static::$database['attributes'];
            }
            if (!$db->isActive) {
                $db->open();
            }
            static::$db = $db;
        }

        return static::$db;
    }

    /**
     * Tests that precision isn't lost for log timestamps.
     * @see https://github.com/yiisoft/yii2/issues/7384
     */
    public function testTimestamp(): void
    {
        $logger = Yii::getLogger();

        $time = 1424865393.0105;

        // forming message data manually in order to set time
        $messsageData = [
            'test',
            Logger::LEVEL_WARNING,
            'test',
            $time,
            [],
        ];

        $logger->messages[] = $messsageData;
        $logger->flush(true);

        $query = (new Query())->select('log_time')->from(self::$logTable)->where(['category' => 'test']);
        $loggedTime = $query->createCommand(self::getConnection())->queryScalar();
        static::assertEquals($time, $loggedTime);
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/12171
     */
    public function testLastInsertIdWhenMessagesAreFlushedDuringInsert(): void
    {
        $db = self::getConnection();
        $logger = Yii::getLogger();
        $target = new class extends Target {
            public $db;
            public $table;
            public $exportInterval = 1;

            public function export()
            {
                $this->db->pdo->exec("INSERT INTO {$this->table} (category) VALUES ('flushed')");
            }
        };
        $target->db = $db;
        $target->table = $db->quoteTableName($db->getSchema()->getRawTableName(self::$logTable));

        $logger->flush(true);
        $flushInterval = $logger->flushInterval;
        $logger->flushInterval = 1;
        Yii::$app->log->targets['flushed'] = $target;

        try {
            foreach (['first', 'second'] as $category) {
                $result = $db->getSchema()->insert(self::$logTable, ['category' => $category]);
                $ids[$category] = $result['id'];

                $this->assertSame(1, $logger->flushInterval);
                $this->assertSame([], $logger->messages);
            }
        } finally {
            unset(Yii::$app->log->targets['flushed']);
            $logger->flushInterval = $flushInterval;
        }

        $query = (new Query())->select('id')->from(self::$logTable);
        foreach ($ids as $category => $id) {
            $this->assertEquals($query->where(['category' => $category])->scalar($db), $id);
        }
        $this->assertNotFalse($query->where(['category' => 'flushed'])->scalar($db));
    }

    public function testTransactionRollBack(): void
    {
        $db = self::getConnection();
        $logger = Yii::getLogger();

        $tx = $db->beginTransaction();

        $messsageData = [
            'test',
            Logger::LEVEL_WARNING,
            'test',
            time(),
            [],
        ];

        $logger->messages[] = $messsageData;
        $logger->flush(true);

        // current db connection should still have a transaction
        $this->assertNotNull($db->transaction);
        // log db connection should not have transaction

        $dbTarget = Yii::$app->log->targets['db'];
        $this->assertInstanceOf(DbTarget::class, $dbTarget);
        $this->assertNull($dbTarget->db->transaction);

        $tx->rollBack();

        $query = (new Query())->select('COUNT(*)')->from(self::$logTable)->where(['category' => 'test', 'message' => 'test']);
        $count = $query->createCommand($db)->queryScalar();
        static::assertEquals(1, $count);
    }
}
