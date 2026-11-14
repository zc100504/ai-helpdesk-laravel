<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Python's /predict answers HTTP 200 with status "error" when a model fails, so
 * a successful HTTP response doesn't mean there is a prediction. Tickets must
 * still be saved, and the failure must be logged and reported honestly.
 */
class MlTriageFailureTest extends TestCase
{
    use RefreshDatabase;

    private const PREDICTION = [
        'status' => 'success',
        'predicted_category' => 'Infrastruktur dan Inovasi Desa',
        'predicted_priority' => 'tinggi',
        'predicted_pic' => 'Kasi Pelayanan',
        'confidence_category' => 0.91,
        'confidence_priority' => 0.81,
        'confidence_pic' => 0.71,
    ];

    private const ERROR_BODY = [
        'status' => 'error',
        'error' => 'CUDA out of memory',
        'predicted_category' => null,
        'predicted_priority' => null,
        'predicted_pic' => null,
        'confidence_category' => null,
        'confidence_priority' => null,
        'confidence_pic' => null,
    ];

    private const NOT_DONE = 'layanan AI sedang tidak tersedia';
    private const DONE = 'sudah diisi saran AI';

    private function submitAsVillager()
    {
        $villager = User::factory()->create(['role' => 'villager', 'phone' => '081234567890']);

        return $this->actingAs($villager)->post(route('ticket.store'), [
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati sejak kemarin.',
        ]);
    }

    private function submitWalkIn()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        return $this->actingAs($admin)->post(route('admin.tickets.store-walkin'), [
            'villager_name' => 'Wayan Sudana',
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati sejak kemarin.',
        ]);
    }

    private function assertNoPrediction(Ticket $ticket): void
    {
        $prediction = $ticket->mlPrediction;
        $this->assertNull($prediction->predicted_category);
        $this->assertNull($prediction->predicted_priority);
        $this->assertNull($prediction->predicted_pic);
        $this->assertSame('pending', $prediction->status);
    }

    private function assertFailureLogged(string $reason): void
    {
        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message) => str_contains($message, 'ticket')
                && str_contains($message, $reason));
    }

    public static function failures(): array
    {
        return [
            'HTTP 200 with status error' => [self::ERROR_BODY, 200, 'CUDA out of memory'],
            'HTTP 500' => [['detail' => 'Internal Server Error'], 500, 'HTTP 500'],
            'HTTP 200 with an unexpected body' => [['hello' => 'world'], 200, 'HTTP 200'],
        ];
    }

    // ── Villager report ─────────────────────────────────────────────────

    public function test_villager_report_stores_a_successful_prediction(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]);
        Log::spy();

        $this->submitAsVillager()->assertRedirect(); // redirect after POST (DEF-1)

        $prediction = Ticket::firstOrFail()->mlPrediction;
        $this->assertSame('tinggi', $prediction->predicted_priority);
        $this->assertSame('Kasi Pelayanan', $prediction->predicted_pic);
        Log::shouldNotHaveReceived('warning');
    }

    #[DataProvider('failures')]
    public function test_villager_report_survives_and_logs_an_ml_failure(array $body, int $status, string $reason): void
    {
        Http::fake(['rag.test/predict' => Http::response($body, $status)]);
        Log::spy();

        $this->submitAsVillager()->assertRedirect(); // redirect after POST (DEF-1)

        $ticket = Ticket::firstOrFail();
        $this->assertNoPrediction($ticket);
        $this->assertTrue($ticket->created_at->copy()->addHours(168)->eq($ticket->sla_deadline), 'SLA falls back to sedang');
        $this->assertFailureLogged($reason);
    }

    public function test_villager_report_survives_and_logs_an_unreachable_service(): void
    {
        Http::fake(['rag.test/predict' => Http::failedConnection('connection refused')]);
        Log::spy();

        $this->submitAsVillager()->assertRedirect(); // redirect after POST (DEF-1)

        $this->assertNoPrediction(Ticket::firstOrFail());
        $this->assertFailureLogged('connection refused');
    }

    // ── Walk-in report ──────────────────────────────────────────────────

    public function test_walk_in_says_the_ai_filled_it_only_when_it_did(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]);
        Log::spy();

        $response = $this->submitWalkIn();

        $response->assertSessionHas('success', fn (string $message) => str_contains($message, self::DONE));
        $this->assertSame('tinggi', Ticket::firstOrFail()->mlPrediction->predicted_priority);
        Log::shouldNotHaveReceived('warning');
    }

    #[DataProvider('failures')]
    public function test_walk_in_tells_the_admin_when_the_ai_failed(array $body, int $status, string $reason): void
    {
        Http::fake(['rag.test/predict' => Http::response($body, $status)]);
        Log::spy();

        $response = $this->submitWalkIn();

        $response->assertSessionHas('success', fn (string $message) => str_contains($message, self::NOT_DONE));
        $this->assertNoPrediction(Ticket::firstOrFail());
        $this->assertFailureLogged($reason);
    }

    public function test_walk_in_audit_log_records_that_the_ai_was_unavailable(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::ERROR_BODY)]);

        $this->submitWalkIn();

        $this->assertDatabaseHas('audit_logs', ['action' => 'ticket.walkin_created']);
        $this->assertStringContainsString(
            'unavailable',
            (string) \Illuminate\Support\Facades\DB::table('audit_logs')
                ->where('action', 'ticket.walkin_created')
                ->value('new_values')
        );
    }
}
