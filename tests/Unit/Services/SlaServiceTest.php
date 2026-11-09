<?php

namespace Tests\Unit\Services;

use App\Models\MlPrediction;
use App\Models\Ticket;
use App\Services\SlaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SlaServiceTest extends TestCase
{
    use RefreshDatabase;

    private const NOW = '2026-06-15 12:00:00';

    /** A saved ticket; created_at and sla_deadline can be set directly. */
    private function ticket(array $attributes = [], array $prediction = []): Ticket
    {
        $ticket = new Ticket();
        $ticket->forceFill([
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati sejak kemarin.',
            'status' => 'open',
            ...$attributes,
        ])->save();

        if ($prediction) {
            MlPrediction::create(['ticket_id' => $ticket->id, ...$prediction]);
        }

        return $ticket->fresh();
    }

    /** A ticket that isn't saved, with its SLA window relative to the frozen clock. */
    private function ticketWithWindow(string $createdAt, string $deadline, string $status = 'open'): Ticket
    {
        $this->travelTo(Carbon::parse(self::NOW));

        return (new Ticket())->forceFill([
            'status' => $status,
            'created_at' => Carbon::parse($createdAt),
            'sla_deadline' => Carbon::parse($deadline),
        ]);
    }

    // ── calculateDeadline ───────────────────────────────────────────────

    #[DataProvider('priorityHours')]
    public function test_deadline_is_counted_from_creation_by_priority(string $priority, int $hours): void
    {
        $createdAt = Carbon::parse(self::NOW);

        $deadline = SlaService::calculateDeadline($priority, $createdAt);

        $this->assertTrue($createdAt->copy()->addHours($hours)->eq($deadline));
    }

    public static function priorityHours(): array
    {
        return [
            'darurat' => ['darurat', 24],
            'tinggi' => ['tinggi', 72],
            'sedang' => ['sedang', 168],
            'rendah' => ['rendah', 336],
        ];
    }

    #[DataProvider('unknownPriorities')]
    public function test_missing_or_unknown_priority_falls_back_to_sedang(?string $priority): void
    {
        $createdAt = Carbon::parse(self::NOW);

        $deadline = SlaService::calculateDeadline($priority, $createdAt);

        $this->assertTrue($createdAt->copy()->addHours(168)->eq($deadline));
    }

    public static function unknownPriorities(): array
    {
        return ['null (ML down)' => [null], 'unknown label' => ['high']];
    }

    public function test_calculating_a_deadline_does_not_change_the_creation_time(): void
    {
        $createdAt = Carbon::parse(self::NOW);

        SlaService::calculateDeadline('darurat', $createdAt);

        $this->assertSame(self::NOW, $createdAt->format('Y-m-d H:i:s'));
    }

    // ── priorityOf / deadlineFor ────────────────────────────────────────

    public function test_admin_priority_overrides_the_ml_prediction(): void
    {
        $ticket = $this->ticket(prediction: ['predicted_priority' => 'rendah', 'admin_priority' => 'darurat']);

        $this->assertSame('darurat', SlaService::priorityOf($ticket));
    }

    public function test_ml_prediction_is_used_when_admin_has_not_set_a_priority(): void
    {
        $ticket = $this->ticket(prediction: ['predicted_priority' => 'tinggi']);

        $this->assertSame('tinggi', SlaService::priorityOf($ticket));
    }

    public function test_priority_is_null_without_a_prediction(): void
    {
        $this->assertNull(SlaService::priorityOf($this->ticket()));
    }

    public function test_deadline_for_a_ticket_uses_its_effective_priority_and_creation_time(): void
    {
        $createdAt = Carbon::parse('2026-06-01 08:00:00');
        $ticket = $this->ticket(
            ['created_at' => $createdAt],
            ['predicted_priority' => 'rendah', 'admin_priority' => 'tinggi']
        );

        $this->assertTrue($createdAt->copy()->addHours(72)->eq(SlaService::deadlineFor($ticket)));
    }

    public function test_deadline_for_a_ticket_without_prediction_is_sedang(): void
    {
        $createdAt = Carbon::parse('2026-06-01 08:00:00');
        $ticket = $this->ticket(['created_at' => $createdAt]);

        $this->assertTrue($createdAt->copy()->addHours(168)->eq(SlaService::deadlineFor($ticket)));
    }

    public function test_deadline_for_an_unsaved_ticket_counts_from_now(): void
    {
        $this->travelTo(Carbon::parse(self::NOW));

        $deadline = SlaService::deadlineFor(new Ticket());

        $this->assertTrue(Carbon::parse(self::NOW)->addHours(168)->eq($deadline));
    }

    // ── getStatus ───────────────────────────────────────────────────────

    #[DataProvider('closedStatuses')]
    public function test_closed_tickets_are_resolved_even_past_the_deadline(string $status): void
    {
        $ticket = $this->ticketWithWindow('2026-06-01 12:00:00', '2026-06-02 12:00:00', $status);

        $this->assertSame('resolved', SlaService::getStatus($ticket));
    }

    public static function closedStatuses(): array
    {
        return ['resolved' => ['resolved'], 'closed' => ['closed']];
    }

    public function test_ticket_without_a_deadline_has_status_none(): void
    {
        $this->assertSame('none', SlaService::getStatus((new Ticket())->forceFill(['status' => 'open'])));
    }

    public function test_ticket_past_its_deadline_is_overdue(): void
    {
        // Deadline one second ago
        $ticket = $this->ticketWithWindow('2026-06-14 11:59:59', '2026-06-15 11:59:59');

        $this->assertSame('overdue', SlaService::getStatus($ticket));
    }

    public function test_ticket_exactly_at_its_deadline_is_not_yet_overdue(): void
    {
        $ticket = $this->ticketWithWindow('2026-06-14 12:00:00', self::NOW);

        $this->assertSame('at_risk', SlaService::getStatus($ticket));
    }

    public function test_ticket_with_plenty_of_time_left_is_on_track(): void
    {
        $ticket = $this->ticketWithWindow('2026-06-15 11:00:00', '2026-06-16 11:00:00');

        $this->assertSame('on_track', SlaService::getStatus($ticket));
    }

    public function test_exactly_twenty_percent_of_the_window_left_is_still_on_track(): void
    {
        // 24h window, 4h48m (exactly 20%) left
        $ticket = $this->ticketWithWindow('2026-06-14 16:48:00', '2026-06-15 16:48:00');

        $this->assertSame('on_track', SlaService::getStatus($ticket));
    }

    public function test_just_under_twenty_percent_of_the_window_left_is_at_risk(): void
    {
        // 24h window, 4h47m59s left
        $ticket = $this->ticketWithWindow('2026-06-14 16:47:59', '2026-06-15 16:47:59');

        $this->assertSame('at_risk', SlaService::getStatus($ticket));
    }

    public function test_at_risk_is_measured_against_the_tickets_own_window(): void
    {
        // Both have 20h left: that is 83% of a 24h window but only 6% of a 336h one
        $shortWindow = $this->ticketWithWindow('2026-06-15 08:00:00', '2026-06-16 08:00:00');
        $longWindow = $this->ticketWithWindow('2026-06-02 08:00:00', '2026-06-16 08:00:00');

        $this->assertSame('on_track', SlaService::getStatus($shortWindow));
        $this->assertSame('at_risk', SlaService::getStatus($longWindow));
    }

    public function test_on_hold_does_not_pause_the_clock(): void
    {
        $ticket = $this->ticketWithWindow('2026-06-01 12:00:00', '2026-06-02 12:00:00', 'Ditangguhkan');

        $this->assertSame('overdue', SlaService::getStatus($ticket));
    }

    // ── getTimeLabel ────────────────────────────────────────────────────

    #[DataProvider('timeLabels')]
    public function test_time_label_for_open_tickets(string $deadline, string $expected): void
    {
        $ticket = $this->ticketWithWindow('2026-06-01 12:00:00', $deadline);

        $this->assertSame($expected, SlaService::getTimeLabel($ticket));
    }

    public static function timeLabels(): array
    {
        return [
            'days and hours left' => ['2026-06-17 15:00:00', 'sisa 2 hari 3 jam'],
            'hours and minutes left' => ['2026-06-15 17:10:00', 'sisa 5 jam 10 mnt'],
            'minutes left' => ['2026-06-15 12:45:00', 'sisa 45 mnt'],
            'exactly at the deadline' => [self::NOW, 'sisa 0 mnt'],
            'days and hours late' => ['2026-06-14 10:00:00', 'terlambat 1 hari 2 jam'],
            'hours and minutes late' => ['2026-06-15 09:30:00', 'terlambat 2 jam 30 mnt'],
            'minutes late' => ['2026-06-15 11:30:00', 'terlambat 30 mnt'],
        ];
    }

    public function test_time_label_without_a_deadline_is_a_dash(): void
    {
        $this->assertSame('—', SlaService::getTimeLabel((new Ticket())->forceFill(['status' => 'open'])));
    }

    public function test_time_label_for_a_closed_ticket_without_a_deadline(): void
    {
        $this->assertSame('Selesai', SlaService::getTimeLabel((new Ticket())->forceFill(['status' => 'resolved'])));
    }

    public function test_time_label_for_a_ticket_resolved_on_time(): void
    {
        $ticket = $this->ticket([
            'status' => 'resolved',
            'sla_deadline' => Carbon::parse('2026-06-02 12:00:00'),
            'resolved_at' => Carbon::parse('2026-06-02 11:00:00'),
        ]);

        $this->assertSame('Selesai tepat waktu', SlaService::getTimeLabel($ticket));
    }

    public function test_time_label_for_a_ticket_resolved_late(): void
    {
        $ticket = $this->ticket([
            'status' => 'closed',
            'sla_deadline' => Carbon::parse('2026-06-02 12:00:00'),
            'resolved_at' => Carbon::parse('2026-06-02 13:00:00'),
        ]);

        $this->assertSame('Selesai terlambat', SlaService::getTimeLabel($ticket));
    }

    // ── sla_breached (Ticket saving hook) ───────────────────────────────

    public function test_resolving_after_the_deadline_marks_the_ticket_as_breached(): void
    {
        $ticket = $this->ticket(['sla_deadline' => Carbon::parse('2026-06-02 12:00:00')]);

        $ticket->update(['status' => 'resolved', 'resolved_at' => Carbon::parse('2026-06-02 12:00:01')]);

        $this->assertTrue($ticket->fresh()->sla_breached);
    }

    public function test_resolving_exactly_at_the_deadline_is_not_a_breach(): void
    {
        $ticket = $this->ticket(['sla_deadline' => Carbon::parse('2026-06-02 12:00:00')]);

        $ticket->update(['status' => 'resolved', 'resolved_at' => Carbon::parse('2026-06-02 12:00:00')]);

        $this->assertFalse($ticket->fresh()->sla_breached);
    }

    public function test_reopening_a_breached_ticket_clears_the_flag(): void
    {
        $ticket = $this->ticket([
            'status' => 'resolved',
            'sla_deadline' => Carbon::parse('2026-06-02 12:00:00'),
            'resolved_at' => Carbon::parse('2026-06-03 12:00:00'),
        ]);
        $this->assertTrue($ticket->sla_breached);

        $ticket->update(['status' => 'in_progress']);

        $this->assertFalse($ticket->fresh()->sla_breached);
    }

    // ── getMetrics ──────────────────────────────────────────────────────
    // Real clock, not travelTo(): Ticket::slaAtRisk compares with the DATABASE's now().

    public function test_metrics_on_an_empty_database(): void
    {
        $this->assertSame([
            'total_resolved' => 0,
            'within_sla' => 0,
            'sla_percentage' => null,
            'currently_overdue' => 0,
            'currently_at_risk' => 0,
        ], SlaService::getMetrics());
    }

    public function test_metrics_percentage_counts_only_closed_tickets_with_a_deadline(): void
    {
        $deadline = Carbon::parse('2026-06-02 12:00:00');
        $onTime = Carbon::parse('2026-06-02 11:00:00');
        $late = Carbon::parse('2026-06-03 11:00:00');

        $this->ticket(['status' => 'resolved', 'sla_deadline' => $deadline, 'resolved_at' => $onTime]);
        $this->ticket(['status' => 'closed', 'sla_deadline' => $deadline, 'resolved_at' => $onTime]);
        $this->ticket(['status' => 'resolved', 'sla_deadline' => $deadline, 'resolved_at' => $late]);
        // Not counted: no deadline
        $this->ticket(['status' => 'resolved', 'resolved_at' => $late]);

        $metrics = SlaService::getMetrics();

        $this->assertSame(3, $metrics['total_resolved']);
        $this->assertSame(2, $metrics['within_sla']);
        $this->assertSame(67, $metrics['sla_percentage']);
    }

    public function test_metrics_count_open_tickets_at_risk_and_overdue(): void
    {
        $this->ticket(['created_at' => now()->subHours(30), 'sla_deadline' => now()->subHours(6)]);
        $this->ticket(['created_at' => now()->subHours(30), 'sla_deadline' => now()->subHours(6), 'status' => 'Ditangguhkan']);
        $this->ticket(['created_at' => now()->subHours(20), 'sla_deadline' => now()->addHours(4)]);
        $this->ticket(['created_at' => now()->subHour(), 'sla_deadline' => now()->addHours(23)]);
        // Closed tickets are never overdue or at risk
        $this->ticket([
            'status' => 'resolved',
            'created_at' => now()->subHours(30),
            'sla_deadline' => now()->subHours(6),
            'resolved_at' => now()->subHours(7),
        ]);

        $metrics = SlaService::getMetrics();

        $this->assertSame(2, $metrics['currently_overdue']);
        $this->assertSame(1, $metrics['currently_at_risk']);
    }

    /** The at-risk rule exists twice, in PHP and SQL, and the two must agree. */
    #[DataProvider('slaWindows')]
    public function test_status_and_query_scopes_apply_the_same_rule(
        int $hoursAgo,
        int $hoursLeft,
        string $status,
        string $expected
    ): void {
        $ticket = $this->ticket([
            'status' => $status,
            'created_at' => now()->subHours($hoursAgo),
            'sla_deadline' => now()->addHours($hoursLeft),
        ]);

        $this->assertSame($expected, SlaService::getStatus($ticket));
        $this->assertSame($expected === 'at_risk', Ticket::slaAtRisk()->whereKey($ticket->id)->exists(), 'slaAtRisk scope');
        $this->assertSame($expected === 'overdue', Ticket::slaOverdue()->whereKey($ticket->id)->exists(), 'slaOverdue scope');
    }

    public static function slaWindows(): array
    {
        return [
            '24h window, new' => [1, 23, 'open', 'on_track'],
            '24h window, 25% left' => [18, 6, 'open', 'on_track'],
            '24h window, 17% left' => [20, 4, 'open', 'at_risk'],
            '168h window, 40% left' => [100, 68, 'open', 'on_track'],
            '168h window, 17% left' => [140, 28, 'open', 'at_risk'],
            'past deadline' => [30, -6, 'open', 'overdue'],
            'on hold, nearly out' => [20, 4, 'Ditangguhkan', 'at_risk'],
            'on hold, late' => [30, -6, 'Ditangguhkan', 'overdue'],
            'in progress, late' => [30, -6, 'in_progress', 'overdue'],
            'resolved, past deadline' => [30, -6, 'resolved', 'resolved'],
            'closed, nearly out' => [20, 4, 'closed', 'resolved'],
        ];
    }

    public function test_ticket_without_a_deadline_is_in_neither_scope(): void
    {
        $ticket = $this->ticket();

        $this->assertFalse(Ticket::slaAtRisk()->whereKey($ticket->id)->exists());
        $this->assertFalse(Ticket::slaOverdue()->whereKey($ticket->id)->exists());
    }
}
