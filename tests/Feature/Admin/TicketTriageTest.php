<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Services\SlaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Admin queue: approving or overriding the AI's suggestion (status,
 * escalation, SLA deadline, audit log) and moving an SLA deadline by hand.
 */
class TicketTriageTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    protected function setUp(): void
    {
        parent::setUp();
        // Auto-retrain only calls Python at 50+ labelled tickets; never here
        Http::fake();
    }

    private function override(array $data = []): array
    {
        return [
            'admin_category' => 'Administrasi Kependudukan',
            'admin_priority' => 'rendah',
            'admin_pic' => 'Kasi Pemerintahan',
            ...$data,
        ];
    }

    // ── Pages ────────────────────────────────

    public function test_admin_queue_and_ticket_page_render(): void
    {
        $admin = $this->admin();
        $ticket = $this->ticket();

        $this->actingAs($admin)->get(route('admin.tickets.index'))->assertOk()->assertSee($ticket->subject);
        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))->assertOk()->assertSee($ticket->subject);
    }

    public function test_queue_search_finds_a_ticket_by_number(): void
    {
        $wanted = $this->ticket(['subject' => 'Sampah menumpuk']);
        $this->ticket(['subject' => 'Lampu jalan mati']);

        $response = $this->actingAs($this->admin())->get(route('admin.tickets.index', ['search' => '#' . $wanted->id]));

        $this->assertSame([$wanted->id], $response->viewData('tickets')->pluck('id')->all());
    }

    // ── Approve ──────────────────────────────

    public function test_approving_starts_work_and_logs_it(): void
    {
        $admin = $this->admin();
        $ticket = $this->ticket();

        $this->actingAs($admin)->post(route('admin.tickets.approve', $ticket))->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame('approved', $ticket->mlPrediction->status);
        $this->assertNull($ticket->escalated_to);
        $this->assertTrue(AuditLog::where([
            'action' => 'ticket.approved', 'target_id' => $ticket->id, 'user_id' => $admin->id,
        ])->exists());
    }

    public function test_approving_a_darurat_ticket_escalates_to_kepala_desa(): void
    {
        $ticket = $this->ticket([], ['predicted_priority' => 'darurat']);

        $this->actingAs($this->admin())->post(route('admin.tickets.approve', $ticket));

        $this->assertSame('kepala_desa', $ticket->fresh()->escalated_to);
    }

    public function test_approving_a_tinggi_ticket_escalates_to_the_sekretaris_desa(): void
    {
        $ticket = $this->ticket([], ['predicted_priority' => 'tinggi']);

        $this->actingAs($this->admin())->post(route('admin.tickets.approve', $ticket));

        $this->assertSame('sekretaris_desa', $ticket->fresh()->escalated_to);
    }

    public function test_approving_a_ticket_without_a_prediction_is_refused(): void
    {
        $ticket = $this->ticket([], null);

        $this->actingAs($this->admin())->post(route('admin.tickets.approve', $ticket))->assertSessionHas('error');

        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_approving_notifies_the_owner_and_the_department(): void
    {
        $owner = $this->villager();
        $pic = $this->pic('Kasi Pelayanan');
        $ticket = $this->ticket(['user_id' => $owner->id]);

        $this->actingAs($this->admin())->post(route('admin.tickets.approve', $ticket));

        $this->assertDatabaseHas('app_notifications', ['user_id' => $owner->id, 'ticket_id' => $ticket->id]);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $pic->id, 'ticket_id' => $ticket->id]);
    }

    // ── O7: a decision is taken once ─────────

    public function test_a_second_approve_from_a_stale_page_is_refused(): void
    {
        $admin = $this->admin();
        $owner = $this->villager();
        $ticket = $this->ticket(['user_id' => $owner->id]);

        $this->actingAs($admin)->post(route('admin.tickets.approve', $ticket))->assertSessionHas('success');
        $notifications = \App\Models\Notification::count();

        $this->actingAs($admin)->post(route('admin.tickets.approve', $ticket))->assertSessionHas('error');

        $this->assertSame(1, AuditLog::where('action', 'ticket.approved')->count());
        $this->assertSame($notifications, \App\Models\Notification::count(), 'no duplicate notifications');
    }

    public function test_approving_a_resolved_ticket_does_not_reopen_it(): void
    {
        $ticket = $this->ticket(['status' => 'resolved', 'resolved_at' => now()]);

        $this->actingAs($this->admin())->post(route('admin.tickets.approve', $ticket))->assertSessionHas('error');

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertSame('pending', $ticket->mlPrediction->status);
        $this->assertFalse(AuditLog::where('action', 'ticket.approved')->exists());
    }

    public function test_override_after_the_decision_is_refused(): void
    {
        foreach (['in_progress', 'Ditangguhkan', 'resolved'] as $status) {
            $ticket = $this->ticket(['status' => $status], ['predicted_priority' => 'sedang']);

            $this->actingAs($this->admin())->post(route('admin.tickets.override', $ticket), $this->override(['admin_priority' => 'darurat']))
                ->assertSessionHas('error');

            $ticket->refresh();
            $this->assertSame($status, $ticket->status, "a $status ticket keeps its status");
            $this->assertNull($ticket->mlPrediction->admin_priority);
            $this->assertNull($ticket->escalated_to);
        }
        $this->assertFalse(AuditLog::where('action', 'ticket.overridden')->exists());
    }

    // ── Override ─────────────────────────────

    public function test_override_replaces_the_suggestion_and_recalculates_the_deadline(): void
    {
        $ticket = $this->ticket([], ['predicted_priority' => 'darurat']);

        $this->actingAs($this->admin())->post(route('admin.tickets.override', $ticket), $this->override())
            ->assertSessionHas('success');

        $ticket->refresh();
        $prediction = $ticket->mlPrediction;
        $this->assertSame('overridden', $prediction->status);
        $this->assertSame('rendah', $prediction->admin_priority);
        $this->assertSame('Kasi Pemerintahan', $prediction->admin_pic);
        $this->assertSame('darurat', $prediction->predicted_priority, 'the AI suggestion is kept for retraining');
        $this->assertNull($ticket->escalated_to);
        $this->assertSame(
            $ticket->created_at->copy()->addHours(SlaService::SLA_HOURS['rendah'])->toDateTimeString(),
            $ticket->sla_deadline->toDateTimeString()
        );
        $log = AuditLog::where('action', 'ticket.overridden')->sole();
        $this->assertSame('darurat', $log->old_values['predicted_priority']);
        $this->assertSame('rendah', $log->new_values['admin_priority']);
    }

    public function test_override_to_darurat_escalates_to_kepala_desa(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->admin())->post(route('admin.tickets.override', $ticket), $this->override(['admin_priority' => 'darurat']));

        $this->assertSame('kepala_desa', $ticket->fresh()->escalated_to);
    }

    public function test_override_rejects_an_unknown_priority(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->admin())->post(route('admin.tickets.override', $ticket), $this->override(['admin_priority' => 'kritis']))
            ->assertSessionHasErrors('admin_priority');

        $this->assertSame('pending', $ticket->fresh()->mlPrediction->status);
    }

    // ── Manual SLA deadline ──────────────────

    public function test_admin_moves_the_deadline_in_bali_time_with_a_reason(): void
    {
        Carbon::setTestNow('2026-11-09 02:00:00'); // UTC
        $ticket = $this->ticket(['sla_deadline' => now()->addDay()]);

        $this->actingAs($this->admin())->put(route('admin.tickets.update-sla', $ticket), [
            'sla_deadline' => '2026-11-12T17:00', // WITA = UTC+8
            'sla_reason' => 'Hari raya Galungan',
        ])->assertSessionHas('success');

        $this->assertSame('2026-11-12 09:00:00', $ticket->fresh()->sla_deadline->utc()->toDateTimeString());
        $log = AuditLog::where('action', 'ticket.sla_updated')->sole();
        $this->assertSame('Hari raya Galungan', $log->new_values['reason']);
        Carbon::setTestNow();
    }

    public function test_deadline_cannot_be_moved_into_the_past(): void
    {
        $ticket = $this->ticket(['sla_deadline' => now()->addDay()]);
        $before = $ticket->sla_deadline;

        $this->actingAs($this->admin())->put(route('admin.tickets.update-sla', $ticket), [
            'sla_deadline' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
            'sla_reason' => 'Salah ketik',
        ])->assertSessionHasErrors('sla_deadline');

        $this->assertEquals($before, $ticket->fresh()->sla_deadline);
    }

    public function test_deadline_change_needs_a_reason(): void
    {
        $ticket = $this->ticket(['sla_deadline' => now()->addDay()]);

        $this->actingAs($this->admin())->put(route('admin.tickets.update-sla', $ticket), [
            'sla_deadline' => now('Asia/Makassar')->addDays(3)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('sla_reason');
    }

    public function test_deadline_of_a_resolved_ticket_is_locked(): void
    {
        $ticket = $this->ticket(['status' => 'resolved', 'resolved_at' => now(), 'sla_deadline' => now()->addDay()]);
        $before = $ticket->sla_deadline;

        $this->actingAs($this->admin())->put(route('admin.tickets.update-sla', $ticket), [
            'sla_deadline' => now('Asia/Makassar')->addDays(3)->format('Y-m-d\TH:i'),
            'sla_reason' => 'Coba ubah',
        ])->assertSessionHas('error');

        $this->assertEquals($before, $ticket->fresh()->sla_deadline);
    }

    // ── CSV export ───────────────────────────

    public function test_csv_export_neutralises_spreadsheet_formulas(): void
    {
        $this->ticket(['subject' => '=HYPERLINK("http://evil.test","klik")']);

        $csv = $this->actingAs($this->admin())->get(route('admin.tickets.export'))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertTrue(AuditLog::where('action', 'tickets.exported')->exists());
    }

    public function test_csv_export_uses_the_indonesian_labels_and_bali_time(): void
    {
        // DEF-3 (UAT 2026-11-14): no raw English keys like "in_progress"
        $this->ticket([
            'status' => 'in_progress',
            'created_at' => Carbon::parse('2026-11-10 02:00:00', 'UTC'),
        ], ['predicted_priority' => 'tinggi', 'status' => 'approved']);

        $csv = $this->actingAs($this->admin())->get(route('admin.tickets.export'))->streamedContent();

        $this->assertStringContainsString('Judul', $csv);
        $this->assertStringContainsString('Sedang ditangani', $csv);
        $this->assertStringContainsString('Disetujui', $csv);
        $this->assertStringContainsString('Tinggi', $csv);
        $this->assertStringContainsString('2026-11-10 10:00', $csv, 'created_at in WITA (UTC+8)');
        foreach (['in_progress', 'approved', ',yes,', ',no,'] as $raw) {
            $this->assertStringNotContainsString($raw, $csv);
        }
    }

    public function test_ticket_without_a_prediction_can_still_be_routed_by_hand(): void
    {
        $ticket = $this->ticket([], null);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee(route('admin.tickets.override', $ticket))
            ->assertDontSee(route('admin.tickets.approve', $ticket));

        $this->actingAs($admin)->post(route('admin.tickets.override', $ticket), $this->override(['admin_priority' => 'tinggi']))
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('overridden', $ticket->mlPrediction->status);
        $this->assertSame('Kasi Pemerintahan', $ticket->mlPrediction->admin_pic);
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame('sekretaris_desa', $ticket->escalated_to);
        $this->assertSame(
            $ticket->created_at->copy()->addHours(SlaService::SLA_HOURS['tinggi'])->toDateTimeString(),
            $ticket->sla_deadline->toDateTimeString()
        );
    }
}
