<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Numbers for the admin Dasbor page (/admin/dashboard). Every figure is
 * scoped to the selected period (last 7 / 30 / 90 days, in WITA) and,
 * where it helps, compared with the period of the same length before it.
 * Computed with aggregate SQL and cached briefly — the page is read often
 * and the numbers don't need to be live to the second.
 */
class DashboardService
{
    public const PERIODS        = [7, 30, 90];
    public const DEFAULT_PERIOD = 30;

    private const TZ            = 'Asia/Makassar';
    private const CACHE_SECONDS = 300;

    // Stored timestamps are UTC (app timezone) — shift to WITA before taking the date
    private const LOCAL = "((%s AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Makassar')";

    private CarbonImmutable $start;
    private CarbonImmutable $end;
    private CarbonImmutable $prevStart;
    private CarbonImmutable $prevEnd;

    private function __construct(private int $days)
    {
        $this->end       = CarbonImmutable::now(self::TZ)->endOfDay();
        $this->start     = $this->end->subDays($days - 1)->startOfDay();
        $this->prevEnd   = $this->start->subSecond();
        $this->prevStart = $this->start->subDays($days);
    }

    public static function normalisePeriod(mixed $days): int
    {
        return in_array((int) $days, self::PERIODS, true) ? (int) $days : self::DEFAULT_PERIOD;
    }

    public static function for(int $days): array
    {
        $days = self::normalisePeriod($days);

        // v5 — bump whenever the array shape changes (old cached arrays differ)
        return Cache::remember("admin.dashboard.v5.{$days}", self::CACHE_SECONDS,
            fn () => (new self($days))->build());
    }

    private function build(): array
    {
        $cur  = $this->range($this->start, $this->end);
        $prev = $this->range($this->prevStart, $this->prevEnd);

        return [
            'days'      => $this->days,
            'from'      => $this->start->toDateString(),
            'to'        => $this->end->toDateString(),
            'weekly'    => $this->weekly(),
            'tickets'   => $this->ticketMetrics($cur, $prev),
            'villagers' => $this->villagerMetrics($cur, $prev),
        ];
    }

    // ── Tickets ──────────────────────────────

    private function ticketMetrics(array $cur, array $prev): array
    {
        $total     = DB::table('tickets')->whereBetween('created_at', $cur)->count();
        $prevTotal = DB::table('tickets')->whereBetween('created_at', $prev)->count();

        // Current status of the tickets submitted in the period; "closed"
        // counts as done alongside "resolved"
        $byStatus = DB::table('tickets')->whereBetween('created_at', $cur)
            ->selectRaw('status, COUNT(*) AS c')->groupBy('status')->pluck('c', 'status');
        $status = [
            'open'         => (int) ($byStatus['open'] ?? 0),
            'in_progress'  => (int) ($byStatus['in_progress'] ?? 0),
            'Ditangguhkan' => (int) ($byStatus['Ditangguhkan'] ?? 0),
            'resolved'     => (int) ($byStatus['resolved'] ?? 0) + (int) ($byStatus['closed'] ?? 0),
        ];

        $withPrediction = fn () => DB::table('tickets AS t')
            ->join('ml_predictions AS p', 'p.ticket_id', '=', 't.id')
            ->whereBetween('t.created_at', $cur);

        $categories = $withPrediction()
            ->selectRaw('COALESCE(p.admin_category, p.predicted_category) AS name, COUNT(*) AS c')
            ->whereRaw('COALESCE(p.admin_category, p.predicted_category) IS NOT NULL')
            ->groupBy('name')->orderByDesc('c')->orderBy('name')
            ->pluck('c', 'name')->map(fn ($c) => (int) $c)->all();

        $byPriority = $withPrediction()
            ->selectRaw('COALESCE(p.admin_priority, p.predicted_priority) AS name, COUNT(*) AS c')
            ->groupBy('name')->pluck('c', 'name');
        $priority = [];
        foreach (['darurat', 'tinggi', 'sedang', 'rendah'] as $level) {
            $priority[$level] = (int) ($byPriority[$level] ?? 0);
        }

        $ai = $withPrediction()
            ->selectRaw("
                COUNT(*) FILTER (WHERE p.status = 'approved')   AS approved,
                COUNT(*) FILTER (WHERE p.status = 'overridden') AS overridden
            ")->first();
        $decided = $ai->approved + $ai->overridden;

        return [
            'total'      => $total,
            'prev_total' => $prevTotal,
            'trend'      => $this->buckets(DB::table('tickets')->whereBetween('created_at', $cur), 'created_at', $this->start),
            'status'     => $status,
            'categories' => $categories,
            'priority'   => $priority,
            'on_time'    => $this->onTimeRate($cur),
            'on_time_prev' => $this->onTimeRate($prev),
            'resolution_days'      => $this->avgResolutionDays($cur),
            'resolution_days_prev' => $this->avgResolutionDays($prev),
            'ai' => [
                'approved'   => (int) $ai->approved,
                'overridden' => (int) $ai->overridden,
                'rate'       => $decided > 0 ? (int) round($ai->approved / $decided * 100) : null,
            ],
            'rating'      => $this->ratings($cur),
            'rating_prev' => $this->ratings($prev)['avg'],
        ];
    }

    /** % of tickets resolved in the range (with a deadline) that met their SLA. */
    private function onTimeRate(array $range): ?int
    {
        $row = DB::table('tickets')
            ->whereBetween('resolved_at', $range)->whereNotNull('sla_deadline')
            ->selectRaw('COUNT(*) AS total, COUNT(*) FILTER (WHERE NOT sla_breached) AS on_time')
            ->first();

        return $row->total > 0 ? (int) round($row->on_time / $row->total * 100) : null;
    }

    private function avgResolutionDays(array $range): ?float
    {
        $days = DB::table('tickets')->whereBetween('resolved_at', $range)
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (resolved_at - created_at)) / 86400) AS d')
            ->value('d');

        return $days !== null ? round((float) $days, 1) : null;
    }

    private function ratings(array $range): array
    {
        $rows = DB::table('tickets')->whereBetween('rated_at', $range)->whereNotNull('rating')
            ->selectRaw('rating, COUNT(*) AS c')->groupBy('rating')->pluck('c', 'rating');

        $dist  = [];
        $sum   = 0;
        foreach ([5, 4, 3, 2, 1] as $stars) {
            $dist[$stars] = (int) ($rows[$stars] ?? 0);
            $sum += $stars * $dist[$stars];
        }
        $total = array_sum($dist);

        return [
            'total' => $total,
            'avg'   => $total > 0 ? round($sum / $total, 1) : null,
            'dist'  => $dist,
        ];
    }

    // ── Villagers & usage ──────────────────────────────

    private function villagerMetrics(array $cur, array $prev): array
    {
        $villagers = fn () => DB::table('users')->where('role', 'villager');

        $accounts = $villagers()->selectRaw('
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE deactivated_at IS NOT NULL) AS inactive
        ')->first();

        // Chats started in the period with at least one villager message
        $chats = DB::table('conversations AS c')
            ->whereBetween('c.created_at', $cur)
            ->whereExists(fn ($q) => $q->from('messages AS m')
                ->whereColumn('m.conversation_id', 'c.id')->where('m.role', 'user'))
            ->selectRaw("
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE c.user_id IS NULL) AS guest,
                COUNT(*) FILTER (WHERE c.status <> 'escalated'
                    AND NOT EXISTS (SELECT 1 FROM tickets t WHERE t.conversation_id = c.id)) AS by_sari
            ")->first();

        return [
            'total'     => (int) $accounts->total,
            'inactive'  => (int) $accounts->inactive,
            'new'       => $villagers()->whereBetween('created_at', $cur)->count(),
            'prev_new'  => $villagers()->whereBetween('created_at', $prev)->count(),
            'new_trend' => $this->buckets($villagers()->whereBetween('created_at', $cur), 'created_at', $this->start),
            'active'      => $this->activeVillagers($cur),
            'prev_active' => $this->activeVillagers($prev),
            'chats' => [
                'total'   => (int) $chats->total,
                'guest'   => (int) $chats->guest,
                'by_sari' => (int) $chats->by_sari,
                'by_sari_rate' => $chats->total > 0 ? (int) round($chats->by_sari / $chats->total * 100) : null,
            ],
        ];
    }

    /**
     * Villagers who used the service in the range: sent Sari a message or
     * submitted a report. (Logins aren't tracked, and activity is the
     * better measure of use anyway.)
     */
    private function activeVillagers(array $range): int
    {
        $chatted = DB::table('conversations AS c')
            ->join('messages AS m', 'm.conversation_id', '=', 'c.id')
            ->where('m.role', 'user')->whereNotNull('c.user_id')
            ->whereBetween('m.created_at', $range)
            ->select('c.user_id AS uid');

        $reported = DB::table('tickets')->whereNotNull('user_id')
            ->whereBetween('created_at', $range)
            ->select('user_id AS uid')
            ->union($chatted);

        return DB::query()->fromSub($reported, 'a')
            ->join('users AS u', 'u.id', '=', 'a.uid')
            ->where('u.role', 'villager')
            ->distinct()->count('a.uid');
    }

    // ── Helpers ──────────────────────────────

    /** [start, end] as UTC strings — the database stores UTC. */
    private function range(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [$from->utc()->toDateTimeString(), $to->utc()->toDateTimeString()];
    }

    /** 90 days is drawn per week; 7 and 30 days per day. */
    private function weekly(): bool
    {
        return $this->days > 30;
    }

    /**
     * Counts per day (or per 7-day block) in WITA, counted from $from, with
     * empty buckets filled as 0. Blocks start at the range's first day (not
     * calendar weeks), so 90 days is 13 equal blocks.
     * @return list<array{date: string, count: int}>
     */
    private function buckets(Builder $query, string $column, CarbonImmutable $from): array
    {
        $step  = $this->weekly() ? 7 : 1;
        $local = sprintf(self::LOCAL, $column);

        // DATE - DATE = whole days in Postgres; integer division picks the block
        $counts = $query->selectRaw("(DATE({$local}) - ?::date) / {$step} AS b, COUNT(*) AS c", [$from->toDateString()])
            ->groupBy('b')->pluck('c', 'b');

        $out = [];
        $n = intdiv($this->days + $step - 1, $step);
        for ($i = 0; $i < $n; $i++) {
            $out[] = ['date' => $from->addDays($i * $step)->toDateString(), 'count' => (int) ($counts[$i] ?? 0)];
        }

        return $out;
    }
}
