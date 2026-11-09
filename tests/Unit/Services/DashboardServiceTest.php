<?php

namespace Tests\Unit\Services;

use App\Models\Ticket;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Dasbor numbers (App\Services\DashboardService): period handling, ticket
 * totals vs the previous period, status/priority breakdowns, on-time rate,
 * ratings and villager activity.
 */
class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    protected function setUp(): void
    {
        parent::setUp();
        // Midday WITA, so "today" is the same date in UTC and Bali
        Carbon::setTestNow('2026-11-09 04:00:00');
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Ticket created $daysAgo days ago (timestamps set directly). */
    private function ticketAgo(int $daysAgo, array $attributes = [], ?array $prediction = []): Ticket
    {
        $ticket = $this->ticket($attributes, $prediction);
        $ticket->forceFill(['created_at' => now()->subDays($daysAgo)])->saveQuietly();

        return $ticket->fresh();
    }

    public function test_unknown_periods_fall_back_to_thirty_days(): void
    {
        $this->assertSame(7, DashboardService::normalisePeriod('7'));
        $this->assertSame(90, DashboardService::normalisePeriod(90));
        $this->assertSame(30, DashboardService::normalisePeriod(14));
        $this->assertSame(30, DashboardService::normalisePeriod('abc'));
    }

    public function test_empty_database_gives_zeros_and_no_averages(): void
    {
        $d = DashboardService::for(30);

        $this->assertSame(0, $d['tickets']['total']);
        $this->assertNull($d['tickets']['on_time']);
        $this->assertNull($d['tickets']['rating']['avg']);
        $this->assertNull($d['tickets']['ai']['rate']);
        $this->assertCount(30, $d['tickets']['trend']);
        $this->assertSame(0, array_sum(array_column($d['tickets']['trend'], 'count')));
    }

    public function test_totals_count_this_period_and_the_one_before(): void
    {
        $this->ticketAgo(0);
        $this->ticketAgo(3);
        $this->ticketAgo(6);
        $this->ticketAgo(8);  // previous 7-day period
        $this->ticketAgo(20); // older than both

        $d = DashboardService::for(7);

        $this->assertSame(3, $d['tickets']['total']);
        $this->assertSame(1, $d['tickets']['prev_total']);
        $this->assertSame(3, array_sum(array_column($d['tickets']['trend'], 'count')));
        $this->assertSame(1, end($d['tickets']['trend'])['count'], 'today is the last bucket');
    }

    public function test_ninety_days_is_drawn_in_weekly_blocks(): void
    {
        $d = DashboardService::for(90);

        $this->assertTrue($d['weekly']);
        $this->assertCount(13, $d['tickets']['trend']);
    }

    public function test_status_counts_closed_as_resolved(): void
    {
        $this->ticketAgo(1, ['status' => 'open']);
        $this->ticketAgo(1, ['status' => 'in_progress']);
        $this->ticketAgo(1, ['status' => 'resolved', 'resolved_at' => now()]);
        $this->ticketAgo(1, ['status' => 'closed', 'resolved_at' => now()]);

        $status = DashboardService::for(30)['tickets']['status'];

        $this->assertSame(['open' => 1, 'in_progress' => 1, 'Ditangguhkan' => 0, 'resolved' => 2], $status);
    }

    public function test_priority_and_ai_use_the_admins_decision_over_the_prediction(): void
    {
        $this->ticketAgo(1, [], ['predicted_priority' => 'sedang', 'admin_priority' => 'darurat', 'status' => 'overridden']);
        $this->ticketAgo(1, [], ['predicted_priority' => 'tinggi', 'status' => 'approved']);
        $this->ticketAgo(1, [], ['predicted_priority' => 'tinggi', 'status' => 'approved']);
        $this->ticketAgo(1, [], ['predicted_priority' => 'rendah', 'status' => 'pending']);

        $t = DashboardService::for(30)['tickets'];

        $this->assertSame(['darurat' => 1, 'tinggi' => 2, 'sedang' => 0, 'rendah' => 1], $t['priority']);
        $this->assertSame(['approved' => 2, 'overridden' => 1, 'rate' => 67], $t['ai']);
    }

    public function test_on_time_rate_counts_resolved_tickets_with_a_deadline(): void
    {
        // Saving hook sets sla_breached from resolved_at vs sla_deadline
        $this->ticketAgo(2, ['status' => 'resolved', 'sla_deadline' => now()->addDay(), 'resolved_at' => now()]);
        $this->ticketAgo(2, ['status' => 'resolved', 'sla_deadline' => now()->addDay(), 'resolved_at' => now()]);
        $this->ticketAgo(2, ['status' => 'resolved', 'sla_deadline' => now()->subDay(), 'resolved_at' => now()]);
        $this->ticketAgo(2, ['status' => 'resolved', 'resolved_at' => now()]); // no deadline: not counted

        $this->assertSame(67, DashboardService::for(30)['tickets']['on_time']);
    }

    public function test_ratings_average_and_breakdown(): void
    {
        foreach ([5, 5, 4, 1] as $stars) {
            $this->ticketAgo(3, ['status' => 'resolved', 'resolved_at' => now(), 'rating' => $stars, 'rated_at' => now()]);
        }

        $rating = DashboardService::for(30)['tickets']['rating'];

        $this->assertSame(4, $rating['total']);
        $this->assertSame(3.8, $rating['avg']);
        $this->assertSame([5 => 2, 4 => 1, 3 => 0, 2 => 0, 1 => 1], $rating['dist']);
    }

    public function test_active_villagers_are_those_who_chatted_or_reported(): void
    {
        $chatted = $this->villager();
        $reported = $this->villager();
        $this->villager(); // signed up, did nothing
        $this->conversation($chatted, ['Halo Sari']);
        $this->ticketAgo(1, ['user_id' => $reported->id]);
        $this->conversation(null, ['Saya tamu']); // guest chats don't count as villagers

        $v = DashboardService::for(30)['villagers'];

        $this->assertSame(3, $v['total']);
        $this->assertSame(2, $v['active']);
        $this->assertSame(2, $v['chats']['total']);
        $this->assertSame(1, $v['chats']['guest']);
    }

    public function test_chats_solved_by_sari_exclude_escalated_or_reported_chats(): void
    {
        $this->conversation(null, ['Jam buka kantor?']);                          // solved by Sari
        $this->conversation(null, ['Jalan rusak'], ['status' => 'escalated']);   // report suggested
        $reported = $this->conversation($this->villager(), ['Lampu mati']);
        $this->ticketAgo(0, ['conversation_id' => $reported->id]);              // became a report

        $chats = DashboardService::for(30)['villagers']['chats'];

        $this->assertSame(3, $chats['total']);
        $this->assertSame(1, $chats['by_sari']);
        $this->assertSame(33, $chats['by_sari_rate']);
    }

    public function test_dashboard_page_renders_for_each_period(): void
    {
        $this->ticketAgo(1, ['status' => 'resolved', 'resolved_at' => now(), 'rating' => 5, 'rated_at' => now()]);
        $admin = $this->admin();

        foreach ([7, 30, 90] as $days) {
            $this->actingAs($admin)->get(route('admin.dashboard', ['days' => $days]))->assertOk();
        }
    }
}
