<?php

namespace Tests\Unit;

use App\Services\RagService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * After `php artisan config:cache` (normal in production) .env isn't loaded, so
 * env() outside config/ returns only its default and the app would call the
 * wrong address. The Python service URL must come from config('services.rag.url').
 */
class RagServiceConfigTest extends TestCase
{
    /** Reads config/services.php as if RAG_SERVICE_URL had this value (null = unset). */
    private function ragUrlWhenEnvIs(?string $value): string
    {
        $saved = [$_ENV['RAG_SERVICE_URL'] ?? null, $_SERVER['RAG_SERVICE_URL'] ?? null, getenv('RAG_SERVICE_URL')];

        try {
            foreach ([$value] as $current) {
                if ($current === null) {
                    unset($_ENV['RAG_SERVICE_URL'], $_SERVER['RAG_SERVICE_URL']);
                    putenv('RAG_SERVICE_URL');
                } else {
                    $_ENV['RAG_SERVICE_URL'] = $_SERVER['RAG_SERVICE_URL'] = $current;
                    putenv("RAG_SERVICE_URL={$current}");
                }
            }

            return (require base_path('config/services.php'))['rag']['url'];
        } finally {
            $_ENV['RAG_SERVICE_URL'] = $saved[0];
            $_SERVER['RAG_SERVICE_URL'] = $saved[1];
            putenv('RAG_SERVICE_URL=' . $saved[2]);
        }
    }

    #[DataProvider('urls')]
    public function test_url_setting(?string $envValue, string $expected): void
    {
        $this->assertSame($expected, $this->ragUrlWhenEnvIs($envValue));
    }

    public static function urls(): array
    {
        return [
            'default is the documented port' => [null, 'http://127.0.0.1:8001'],
            'taken from the environment' => ['http://10.0.0.5:9000', 'http://10.0.0.5:9000'],
            'trailing slash removed' => ['http://10.0.0.5:9000/', 'http://10.0.0.5:9000'],
        ];
    }

    public function test_rag_service_calls_the_configured_url(): void
    {
        config(['services.rag.url' => 'http://configured.test']);
        Http::fake(['configured.test/query' => Http::response(['answer' => 'Halo'])]);

        $result = (new RagService())->query('Halo', 'session-1');

        $this->assertSame('Halo', $result['answer']);
        Http::assertSent(fn (Request $request) => $request->url() === 'http://configured.test/query');
    }

    public function test_application_code_never_calls_env_directly(): void
    {
        $offenders = [];
        $files = Finder::create()->files()->name('*.php')
            ->in([app_path(), base_path('routes'), resource_path('views')]);

        foreach ($files as $file) {
            // @env() is a Blade directive, not the helper
            if (preg_match('/(?<![@\w>:$])env\(/', $file->getContents())) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders, 'Use config() outside config/: env() is empty after config:cache');
    }
}
