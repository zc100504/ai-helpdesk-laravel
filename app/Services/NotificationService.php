<?php

namespace App\Services;

use App\Models\MlPrediction;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * In-system notifications + the Desa Punggul notification matrix.
 *
 *   Event                 Admin  PIC dept  Sekdes*  Kepala Desa*  Villager
 *   ticket created          ✓       ✓
 *   approved / overridden           ✓        tinggi    darurat         ✓
 *   resolved                                                          ✓
 *   SLA at risk             ✓       ✓
 *   SLA overdue             ✓       ✓                    ✓
 *   ML retrain started      ✓
 *
 *   * Escalation recipients are notified when the admin confirms the
 *     priority (approve/override) — that is when escalated_to is set and
 *     Kepala Desa / Sekretaris Desa can actually open the ticket.
 *
 * Rules: the user who performed the action is never notified about it;
 * links are stored relative (survive APP_URL changes); the matrix methods
 * never throw — a notification failure must not break ticket handling.
 */
class NotificationService
{
    /**
     * Send notification to one user.
     */
    public static function send(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        string $priority = 'normal',
        ?int $ticketId = null
    ): void {
        Notification::create([
            'user_id'   => $userId,
            'type'      => $type,
            'title'     => $title,
            'message'   => $message,
            'link'      => $link,
            'priority'  => $priority,
            'is_read'   => false,
            'ticket_id' => $ticketId,
        ]);
    }

    /**
     * Send to every user with a role (optionally one department),
     * skipping the user who triggered the event.
     */
    public static function sendToRole(
        string $role,
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        string $priority = 'normal',
        ?int $ticketId = null,
        ?string $department = null
    ): void {
        $userIds = User::where('role', $role)
            ->when($department, fn ($q) => $q->where('department', $department))
            ->when(Auth::id(), fn ($q, $actorId) => $q->where('id', '!=', $actorId))
            ->pluck('id');

        if ($userIds->isEmpty()) {
            return;
        }

        $now = now();
        Notification::insert($userIds->map(fn ($id) => [
            'user_id'    => $id,
            'type'       => $type,
            'title'      => $title,
            'message'    => $message,
            'link'       => $link,
            'priority'   => $priority,
            'is_read'    => false,
            'ticket_id'  => $ticketId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

    /**
     * Send to all admins.
     */
    public static function sendToAdmins(
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        string $priority = 'normal',
        ?int $ticketId = null
    ): void {
        self::sendToRole('admin', $type, $title, $message, $link, $priority, $ticketId);
    }

    /**
     * Send to Kepala Desa.
     */
    public static function sendToKepalaDesa(
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        string $priority = 'urgent',
        ?int $ticketId = null
    ): void {
        self::sendToRole('kepala_desa', $type, $title, $message, $link, $priority, $ticketId);
    }

    /**
     * Notify the PIC staff of one department.
     */
    public static function notifyPicDepartment(
        string $department,
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        string $priority = 'normal',
        ?int $ticketId = null
    ): void {
        self::sendToRole('pic', $type, $title, $message, $link, $priority, $ticketId, $department);
    }

    // ── COMPLETE NOTIFICATION MATRIX ─────────────────────────────────────
    // Called from controllers / the sla:notify command at the right moment.

    /**
     * Ticket created (online or walk-in).
     * Notifies: PIC dept (if ML predicted one) + admins.
     */
    public static function onTicketCreated(Ticket $ticket): void
    {
        self::safely('onTicketCreated', function () use ($ticket) {
            $priority      = self::priorityOf($ticket);
            $priorityLabel = strtoupper($priority);
            $isUrgent      = $priority === 'darurat';
            $subject       = $ticket->subject ?: 'Pengaduan warga baru';

            // No PIC when the ML service was down — admins assign it via Override
            if ($department = self::picDepartmentOf($ticket)) {
                self::notifyPicDepartment(
                    department: $department,
                    type: 'ticket.new',
                    title: $isUrgent ? '🚨 DARURAT: Tiket Baru' : '📋 Tiket Baru',
                    message: "[{$priorityLabel}] {$subject} — mohon segera ditangani.",
                    link: self::link('pic.tickets.show', $ticket),
                    priority: $isUrgent ? 'urgent' : 'normal',
                    ticketId: $ticket->id
                );
            }

            self::sendToAdmins(
                type: 'ticket.new',
                title: "Tiket Baru #{$ticket->id}" . ($ticket->source === 'walkin' ? ' (walk-in)' : ''),
                message: "[{$priorityLabel}] {$subject}"
                    . ($department ? '' : ' — ML tidak tersedia, tentukan PIC lewat Override.'),
                link: self::link('admin.tickets.show', $ticket),
                priority: $isUrgent ? 'urgent' : 'normal',
                ticketId: $ticket->id
            );
        });
    }

    /**
     * Admin approved or overrode the ML recommendation.
     * Notifies: PIC dept (confirmed assignment), escalation recipient
     * (darurat → Kepala Desa, tinggi → Sekretaris Desa), villager.
     */
    public static function onTicketApproved(Ticket $ticket): void
    {
        self::safely('onTicketApproved', function () use ($ticket) {
            $picLink = self::link('pic.tickets.show', $ticket);
            $subject = $ticket->subject ?: 'Pengaduan warga';

            if ($department = self::picDepartmentOf($ticket)) {
                self::notifyPicDepartment(
                    department: $department,
                    type: 'ticket.assigned',
                    title: '✅ Tiket Ditugaskan',
                    message: "Tiket #{$ticket->id} telah disetujui dan ditugaskan ke {$department}.",
                    link: $picLink,
                    priority: $ticket->escalated_to ? 'high' : 'normal',
                    ticketId: $ticket->id
                );
            }

            if ($ticket->escalated_to === 'kepala_desa') {
                self::sendToKepalaDesa(
                    type: 'ticket.escalated',
                    title: '🚨 DARURAT — Perlu Perhatian Segera',
                    message: "Tiket darurat #{$ticket->id}: {$subject}. Kepala Desa dimohon memantau penanganan.",
                    link: $picLink,
                    priority: 'urgent',
                    ticketId: $ticket->id
                );
            } elseif ($ticket->escalated_to === 'sekretaris_desa') {
                self::notifyPicDepartment(
                    department: 'Sekretaris Desa',
                    type: 'ticket.escalated',
                    title: '⚠️ Tiket Prioritas Tinggi',
                    message: "Tiket #{$ticket->id}: {$subject}. Sekretaris Desa dimohon memantau penanganan.",
                    link: $picLink,
                    priority: 'high',
                    ticketId: $ticket->id
                );
            }

            if ($villager = self::villagerFor($ticket)) {
                self::send(
                    userId: $villager->id,
                    type: 'ticket.received',
                    title: 'Pengaduan Diterima',
                    message: "Pengaduan Anda \"{$subject}\" telah diterima dan sedang diproses oleh petugas desa.",
                    link: self::link('my.reports.show', $ticket),
                    ticketId: $ticket->id
                );
            }
        });
    }

    /**
     * Ticket resolved by a PIC.
     * Notifies: villager (please rate).
     */
    public static function onTicketResolved(Ticket $ticket): void
    {
        self::safely('onTicketResolved', function () use ($ticket) {
            if ($villager = self::villagerFor($ticket)) {
                self::send(
                    userId: $villager->id,
                    type: 'ticket.resolved',
                    title: '✅ Pengaduan Diselesaikan',
                    message: 'Pengaduan Anda telah diselesaikan. Berikan penilaian '
                        . 'untuk membantu kami meningkatkan layanan.',
                    link: self::link('my.reports.show', $ticket),
                    ticketId: $ticket->id
                );
            }
        });
    }

    /**
     * SLA at risk or overdue — called by the sla:notify command
     * (once per ticket per status).
     * Notifies: PIC dept + admins; overdue → also Kepala Desa.
     */
    public static function onSlaWarning(Ticket $ticket, string $status): void
    {
        self::safely('onSlaWarning', function () use ($ticket, $status) {
            $isOverdue = $status === 'overdue';
            $timeLabel = SlaService::getTimeLabel($ticket);
            $picLink   = self::link('pic.tickets.show', $ticket);

            $title = $isOverdue ? '🔴 SLA Terlampaui' : '🟡 SLA Hampir Habis';
            $message = $isOverdue
                ? "Tiket #{$ticket->id} telah melampaui batas waktu SLA ({$timeLabel})."
                : "Tiket #{$ticket->id} — SLA tersisa {$timeLabel}.";

            if ($department = self::picDepartmentOf($ticket)) {
                self::notifyPicDepartment(
                    department: $department,
                    type: "sla.{$status}",
                    title: $title,
                    message: $message,
                    link: $picLink,
                    priority: $isOverdue ? 'urgent' : 'high',
                    ticketId: $ticket->id
                );
            }

            self::sendToAdmins(
                type: "sla.{$status}",
                title: $title,
                message: $message,
                link: self::link('admin.tickets.show', $ticket),
                priority: $isOverdue ? 'urgent' : 'high',
                ticketId: $ticket->id
            );

            if ($isOverdue) {
                self::sendToKepalaDesa(
                    type: 'sla.overdue',
                    title: '🔴 SLA Terlampaui — Perlu Perhatian',
                    message: $message,
                    // Kepala Desa can only open tickets escalated to them
                    link: $ticket->escalated_to === 'kepala_desa' ? $picLink : null,
                    priority: 'urgent',
                    ticketId: $ticket->id
                );
            }
        });
    }

    /**
     * ML retraining started (manual button or auto threshold).
     * Notifies: admins.
     */
    public static function onRetrainTriggered(int $ticketCount, string $trigger = 'auto'): void
    {
        self::safely('onRetrainTriggered', function () use ($ticketCount, $trigger) {
            self::sendToAdmins(
                type: 'ml.retrain',
                title: '🤖 ML Retraining Dimulai',
                message: "Retraining model ML dimulai ({$trigger}) dengan {$ticketCount} "
                    . 'tiket berlabel. Hasil akan tersedia dalam 1-2 jam.',
                link: self::link('admin.ml.index'),
                priority: 'normal'
            );
        });
    }

    /** Labelled-ticket count used in retrain notifications. */
    public static function labelledTicketCount(): int
    {
        return MlPrediction::whereIn('status', ['approved', 'overridden'])->count();
    }

    // ── Read state ──────────────────────────────────────────────────────

    /**
     * Mark notification as read.
     */
    public static function markRead(int $notificationId, int $userId): void
    {
        Notification::where('id', $notificationId)
            ->where('user_id', $userId)
            ->update(['is_read' => true]);
    }

    /**
     * Mark all notifications as read for user.
     */
    public static function markAllRead(int $userId): void
    {
        Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Get unread count for user.
     */
    public static function unreadCount(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    // ── Helpers ─────────────────────────────────────────────────────────

    /** Effective priority — tickets have no priority column. */
    private static function priorityOf(Ticket $ticket): string
    {
        $ticket->loadMissing('mlPrediction');
        return SlaService::priorityOf($ticket) ?? SlaService::DEFAULT_PRIORITY;
    }

    /** Assigned PIC department — same rule as PicTicketController. */
    private static function picDepartmentOf(Ticket $ticket): ?string
    {
        $ticket->loadMissing('mlPrediction');
        return $ticket->mlPrediction?->admin_pic ?? $ticket->mlPrediction?->predicted_pic;
    }

    /** Villager account that owns the ticket (tickets link by user_phone). */
    private static function villagerFor(Ticket $ticket): ?User
    {
        if (blank($ticket->user_phone)) {
            return null;
        }
        return User::where('role', 'villager')
            ->where('phone', $ticket->user_phone)
            ->first();
    }

    /** Relative URL, so stored links survive an APP_URL / domain change. */
    private static function link(string $route, $params = []): string
    {
        return route($route, $params, false);
    }

    private static function safely(string $event, \Closure $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            Log::warning("Notification {$event} failed: " . $e->getMessage());
        }
    }
}
