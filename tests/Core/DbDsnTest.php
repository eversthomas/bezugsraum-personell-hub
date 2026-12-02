<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Config;
use App\Core\Db;
use PHPUnit\Framework\TestCase;

final class DbDsnTest extends TestCase
{
    public function testSocketSkipsThePortAndAHostKeepsIt(): void
    {
        $socket = new Config(['db' => [
            'host' => '/var/run/mysqld/mysqld.sock',
            'port' => 3306,
            'name' => 'personal_hub',
            'charset' => 'utf8mb4',
        ]]);
        self::assertSame(
            'mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=personal_hub;charset=utf8mb4',
            Db::dsn($socket),
        );

        $host = new Config(['db' => [
            'host' => '127.0.0.1',
            'port' => 3307,
            'name' => 'personal_hub',
        ]]);
        self::assertSame(
            'mysql:host=127.0.0.1;port=3307;dbname=personal_hub;charset=utf8mb4',
            Db::dsn($host),
        );
    }
}
