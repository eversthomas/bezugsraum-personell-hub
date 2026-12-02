<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Install\DatabaseHost;
use PHPUnit\Framework\TestCase;

final class DatabaseHostTest extends TestCase
{
    public function testLocalHostsWithPortsAndSockets(): void
    {
        $policy = new DatabaseHost(false);
        $cases = [
            ['localhost', '3306', 'localhost', 3306],
            ['LOCALHOST', '3306', 'localhost', 3306],
            ['127.0.0.1', '3306', '127.0.0.1', 3306],
            ['::1', '3306', '::1', 3306],
            ['localhost:3307', 'abc', 'localhost', 3307],
            ['127.0.0.1:3307', '3306', '127.0.0.1', 3307],
            ['::1:3307', '3306', '::1', 3307],
            ['[::1]', '3306', '::1', 3306],
            ['[::1]:3307', '3306', '::1', 3307],
            ['/var/run/mysqld/mysqld.sock', '', '/var/run/mysqld/mysqld.sock', 0],
        ];
        foreach ($cases as [$raw, $port, $host, $expected]) {
            self::assertSame(['host' => $host, 'port' => $expected], $policy->accept($raw, $port), $raw);
        }
    }

    public function testRemoteHostsNeedTheMarkerAndTricksStayRejected(): void
    {
        $closed = new DatabaseHost(false);
        foreach (['db.example.test', '127.0.0.1.nip.io', 'localhost.example.test', '192.0.2.1', '127.0.0.1;dbname=other'] as $host) {
            self::assertNull($closed->accept($host, '3306'), $host);
        }
        self::assertStringContainsString('allow-remote-db', $closed->explain('db.example.test', '3306'));

        $open = new DatabaseHost(true);
        self::assertSame(['host' => 'db.example.test', 'port' => 3306], $open->accept('db.example.test', '3306'));
        self::assertNull($open->accept('db.example.test;dbname=other', '3306'));
        self::assertNull($open->accept('/tmp/../mysql.sock', ''));
        self::assertNull($open->accept('/tmp/mysql sock', ''));
        self::assertNull($closed->accept('localhost', '0'));
        self::assertNull($closed->accept('localhost', '99999'));
    }
}
