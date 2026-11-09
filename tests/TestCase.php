<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase drops every table, and this project's .env points at the
     * real Supabase database. Checked here, before any trait runs, because a
     * beforeRefreshingDatabase() override in this class would lose to the
     * RefreshDatabase trait's own empty method.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        self::assertIsTestDatabase(
            (string) $app['config']->get('database.default'),
            (array) $app['config']->get('database.connections.' . $app['config']->get('database.default'))
        );

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Any call to the Python service or Gemini that a test didn't fake fails loudly
        Http::preventStrayRequests();

        // Blade's @vite needs public/build, which is gitignored
        $this->withoutVite();
    }

    /** Only the local container from docker-compose.test.yml is acceptable. */
    public static function assertIsTestDatabase(string $driver, array $connection): void
    {
        $isTestDatabase = $driver === 'pgsql'
            && empty($connection['url'])
            && in_array($connection['host'] ?? null, ['127.0.0.1', 'localhost'], true)
            && (string) ($connection['port'] ?? '') === '54329'
            && ($connection['database'] ?? null) === 'helpdesk_test';

        if (! $isTestDatabase) {
            throw new RuntimeException(
                'Refusing to run tests: the database is not the local helpdesk_test container '
                . '(docker-compose.test.yml). Tests would wipe it. Is config cached? Run: php artisan config:clear'
            );
        }
    }
}
