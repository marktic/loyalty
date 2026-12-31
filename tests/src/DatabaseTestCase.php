<?php

declare(strict_types=1);

namespace Marktic\Loyalty\Tests;

use Marktic\Loyalty\Tests\Fixtures\Models\Items;
use Nip\Container\Container;
use Nip\Database\Connections\ConnectionFactory;
use Nip\Records\AbstractModels\Record;

/**
 * Runs against a real MySQL server, because the actions depend on its locks and keys. The database must be only for the
 * tests, as the loyalty tables are emptied. Set LOYALTY_TEST_MYSQL_HOST, _USER, _PASSWORD and _DATABASE, and
 * `-d mysqli.default_port` if the port is not the default one.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected const TABLES = ['mkt_loyalty_point_transactions', 'mkt_loyalty_point_values', 'mkt_loyalty_wallets'];

    protected static $connection = null;

    protected function setUp(): void
    {
        parent::setUp();
        $database = getenv('LOYALTY_TEST_MYSQL_DATABASE');
        if (!$database) {
            self::markTestSkipped('Needs LOYALTY_TEST_MYSQL_DATABASE, a MySQL database only for the tests.');
        }

        $this->loadConfigFromFixture('base');
        self::$connection ??= (new ConnectionFactory())->make([
            'driver' => 'mysql',
            'host' => getenv('LOYALTY_TEST_MYSQL_HOST') ?: '127.0.0.1',
            'username' => getenv('LOYALTY_TEST_MYSQL_USER') ?: 'root',
            'password' => getenv('LOYALTY_TEST_MYSQL_PASSWORD') ?: '',
            'database' => $database,
            'charset' => 'utf8mb4',
            'prefix' => '',
        ], 'main');
        $connection = self::$connection;
        Container::getInstance()->set('db', new class($connection) {
            public function __construct(protected $connection)
            {
            }

            public function connection($name = null)
            {
                return $this->connection;
            }
        });
        Container::getInstance()->set('db.connection', $connection);

        foreach (static::TABLES as $table) {
            $connection->execute("DELETE FROM `$table`");
        }
    }

    /**
     * @param class-string<Items> $manager
     */
    protected function item(string $manager, int $id): Record
    {
        $record = (new $manager())->getNew();
        $record->id = $id;

        return $record;
    }
}
