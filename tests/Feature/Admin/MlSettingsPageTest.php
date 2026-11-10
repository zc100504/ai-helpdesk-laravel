<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Pengaturan AI page. DO2 (2026-11-10): the retrain note always said
 * "berjalan di GPU server AI … satu jam", but the live VM has no GPU. The
 * note now follows the device /predict/health reports.
 */
class MlSettingsPageTest extends TestCase
{
    use HelpdeskFactory, RefreshDatabase;

    private function fakeAiService(string $device): void
    {
        $model = fn (string $file, float $f1) => ['file' => $file, 'exists' => true, 'f1' => $f1];

        Http::fake([
            'rag.test/predict/health' => Http::response([
                'status' => 'ok',
                'device' => $device,
                'models' => [
                    'category' => $model('indobert_ft_run1_lr2e5.pt', 0.7832),
                    'priority' => $model('priority_indobert_pri_run1_lr2e5_b8.pt', 0.6819),
                    'pic' => $model('triage_model.joblib', 0.8024),
                ],
            ]),
            'rag.test/retrain/status' => Http::response([
                'status' => 'idle',
                'labelled_tickets' => ['approved' => 4, 'overridden' => 1, 'total' => 5],
                'min_tickets_required' => 50,
                'real_data_weight' => 3,
                'retrain_history' => [],
            ]),
        ]);
    }

    public static function devices(): array
    {
        return [
            'live VM (CPU)' => ['cpu', 'Berjalan di <strong>CPU</strong>', 'tanpa GPU', 'berjalan di GPU'],
            'dev PC (GPU)' => ['cuda', 'Berjalan di <strong>CUDA</strong>', 'berjalan di GPU', 'tanpa GPU'],
        ];
    }

    #[DataProvider('devices')]
    public function test_retrain_note_matches_the_ai_servers_hardware(
        string $device, string $runsOn, string $expected, string $notExpected
    ): void {
        $this->fakeAiService($device);

        $page = $this->actingAs($this->admin())->get(route('admin.ml.index'));

        $page->assertOk()
            ->assertSee($runsOn, false)
            ->assertSee($expected)
            ->assertDontSee($notExpected);
    }

    public function test_page_still_loads_when_the_ai_service_is_down(): void
    {
        Http::fake(['rag.test/*' => Http::failedConnection('connection refused')]);

        $this->actingAs($this->admin())->get(route('admin.ml.index'))
            ->assertOk()
            ->assertSee('Layanan AI sedang tidak tersedia')
            ->assertSee('tanpa GPU');   // unknown hardware → the cautious note
    }
}
