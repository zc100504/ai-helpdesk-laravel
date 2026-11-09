<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** The guard that keeps RefreshDatabase away from the real Supabase database. */
class TestDatabaseGuardTest extends TestCase
{
    private const LOCAL = [
        'host' => '127.0.0.1',
        'port' => '54329',
        'database' => 'helpdesk_test',
        'url' => '',
    ];

    public function test_this_test_run_is_on_the_local_container(): void
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('127.0.0.1', config('database.connections.pgsql.host'));
        $this->assertSame('helpdesk_test', config('database.connections.pgsql.database'));
    }

    public function test_local_container_is_accepted(): void
    {
        TestCase::assertIsTestDatabase('pgsql', self::LOCAL);

        $this->addToAssertionCount(1);
    }

    #[DataProvider('unsafeConnections')]
    public function test_anything_else_is_refused(string $driver, array $overrides): void
    {
        $this->expectException(RuntimeException::class);

        TestCase::assertIsTestDatabase($driver, [...self::LOCAL, ...$overrides]);
    }

    public static function unsafeConnections(): array
    {
        return [
            'supabase pooler host' => ['pgsql', ['host' => 'aws-0-ap-northeast-2.pooler.supabase.com']],
            'supabase real database name' => ['pgsql', ['database' => 'postgres']],
            'default postgres port' => ['pgsql', ['port' => '5432']],
            'DB_URL overrides the host' => ['pgsql', ['url' => 'postgresql://user:pw@db.example.com/postgres']],
            'another driver' => ['mysql', []],
        ];
    }
}
