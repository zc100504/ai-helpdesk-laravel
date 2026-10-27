<?php

namespace App\Services;

use App\Models\Ticket;
use Carbon\Carbon;

/**
 * SLA rules for tickets.
 *
 * The SLA clock starts at ticket creation and its length depends on the
 * ticket's effective priority (admin override, else ML prediction, else
 * sedang). A ticket is "at risk" once less than AT_RISK_FRACTION of its
 * own SLA window remains — measured from created_at to sla_deadline, so
 * the Ticket query scopes can apply exactly the same rule in SQL.
 */
class SlaService
{
    // SLA hours per priority
    public const SLA_HOURS = [
        'darurat' => 24,
        'tinggi'  => 72,
        'sedang'  => 168,
        'rendah'  => 336,
    ];

    public const DEFAULT_PRIORITY = 'sedang';
    public const AT_RISK_FRACTION = 0.2;
    public const CLOSED_STATUSES  = ['resolved', 'closed'];

    /** Effective priority: admin override, else ML prediction. */
    public static function priorityOf(Ticket $ticket): ?string
    {
        return $ticket->mlPrediction?->admin_priority
            ?? $ticket->mlPrediction?->predicted_priority;
    }

    /** SLA deadline for a priority, counted from ticket creation. */
    public static function calculateDeadline(?string $priority, Carbon $createdAt): Carbon
    {
        $hours = self::SLA_HOURS[$priority] ?? self::SLA_HOURS[self::DEFAULT_PRIORITY];
        return $createdAt->copy()->addHours($hours);
    }

    /** Deadline for a ticket based on its current effective priority. */
    public static function deadlineFor(Ticket $ticket): Carbon
    {
        return self::calculateDeadline(
            self::priorityOf($ticket),
            $ticket->created_at ?? Carbon::now()
        );
    }

    /**
     * SLA status for a ticket.
     * Returns: resolved | overdue | at_risk | on_track | none
     */
    public static function getStatus(Ticket $ticket): string
    {
        if (in_array($ticket->status, self::CLOSED_STATUSES, true)) {
            return 'resolved';
        }
        if (!$ticket->sla_deadline) {
            return 'none';
        }

        $now      = Carbon::now();
        $deadline = Carbon::parse($ticket->sla_deadline);
        if ($now->gt($deadline)) {
            return 'overdue';
        }

        $window    = Carbon::parse($ticket->created_at)->diffInSeconds($deadline);
        $remaining = $now->diffInSeconds($deadline);

        return $remaining < $window * self::AT_RISK_FRACTION
            ? 'at_risk'
            : 'on_track';
    }

    /** Human-readable time left / overdue, or the resolution outcome. */
    public static function getTimeLabel(Ticket $ticket): string
    {
        if (in_array($ticket->status, self::CLOSED_STATUSES, true)) {
            if (!$ticket->sla_deadline) {
                return 'Selesai';
            }
            return $ticket->sla_breached ? 'Selesai terlambat' : 'Selesai tepat waktu';
        }
        if (!$ticket->sla_deadline) {
            return '—';
        }

        $now      = Carbon::now();
        $deadline = Carbon::parse($ticket->sla_deadline);
        $diff     = $now->diff($deadline);
        $prefix   = $now->gt($deadline) ? 'terlambat' : 'sisa';

        if ($diff->days > 0) {
            return "{$prefix} {$diff->days} hari {$diff->h} jam";
        }
        if ($diff->h > 0) {
            return "{$prefix} {$diff->h} jam {$diff->i} mnt";
        }
        return "{$prefix} {$diff->i} mnt";
    }

    /**
     * SLA metrics for the admin dashboard, computed in SQL.
     * sla_percentage is null until at least one ticket with a deadline
     * has been resolved (0% would misleadingly suggest every one failed).
     */
    public static function getMetrics(): array
    {
        $resolved = Ticket::whereIn('status', self::CLOSED_STATUSES)
            ->whereNotNull('sla_deadline');

        $total  = (clone $resolved)->count();
        $within = (clone $resolved)->where('sla_breached', false)->count();

        return [
            'total_resolved'    => $total,
            'within_sla'        => $within,
            'sla_percentage'    => $total > 0 ? (int) round($within / $total * 100) : null,
            'currently_overdue' => Ticket::slaOverdue()->count(),
            'currently_at_risk' => Ticket::slaAtRisk()->count(),
        ];
    }
}
