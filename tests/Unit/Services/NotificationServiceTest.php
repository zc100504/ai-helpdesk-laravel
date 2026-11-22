<?php

namespace Tests\Unit\Services;

use App\Models\MlPrediction;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?string $department = null): User
    {
        return User::factory()->create(['role' => $role, 'department' => $department]);
    }

    private function admin(): User
    {
        return $this->user('admin');
    }

    private function pic(string $department = 'Kasi Pelayanan'): User
    {
        return $this->user('pic', $department);
    }

    private function kepalaDesa(): User
    {
        return $this->user('kepala_desa', 'Kepala Desa');
    }

    private function villager(): User
    {
        return $this->user('villager');
    }

    private function ticket(array $attributes = [], array $prediction = []): Ticket
    {
        $ticket = new Ticket();
        $ticket->forceFill([
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati.',
            'status' => 'open',
            ...$attributes,
        ])->save();

        if ($prediction) {
            MlPrediction::create(['ticket_id' => $ticket->id, ...$prediction]);
        }

        return $ticket->fresh();
    }

    /** Ticket the ML routed to Kasi Pelayanan. */
    private function routedTicket(array $attributes = [], string $priority = 'sedang'): Ticket
    {
        return $this->ticket($attributes, [
            'predicted_priority' => $priority,
            'predicted_pic' => 'Kasi Pelayanan',
        ]);
    }

    /** Sorted ids of the users who got a notification of this type. */
    private function recipients(string $type): array
    {
        return Notification::where('type', $type)->pluck('user_id')->sort()->values()->all();
    }

    private function ids(User ...$users): array
    {
        return collect($users)->pluck('id')->sort()->values()->all();
    }

    private function notificationFor(User $user, string $type): Notification
    {
        return Notification::where('user_id', $user->id)->where('type', $type)->firstOrFail();
    }

    private function send(User $user, string $type = 'ticket.new'): void
    {
        NotificationService::send($user->id, $type, 'Judul', 'Pesan');
    }

    // ── send ────────────────────────────────────────────────────────────

    public function test_send_stores_an_unread_notification_with_all_its_fields(): void
    {
        $user = $this->villager();
        $ticket = $this->ticket();

        NotificationService::send($user->id, 'ticket.resolved', 'Judul', 'Pesan', '/my-reports/1', 'high', $ticket->id);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $user->id,
            'type' => 'ticket.resolved',
            'title' => 'Judul',
            'message' => 'Pesan',
            'link' => '/my-reports/1',
            'priority' => 'high',
            'is_read' => false,
            'ticket_id' => $ticket->id,
        ]);
    }

    public function test_send_defaults_to_normal_priority_with_no_link_or_ticket(): void
    {
        $user = $this->villager();

        $this->send($user);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $user->id,
            'priority' => 'normal',
            'link' => null,
            'ticket_id' => null,
        ]);
    }

    // ── sendToRole and its shortcuts ────────────────────────────────────

    public function test_send_to_role_reaches_only_that_role(): void
    {
        $admin1 = $this->admin();
        $admin2 = $this->admin();
        $this->pic();
        $this->villager();

        NotificationService::sendToRole('admin', 'ml.retrain', 'Judul', 'Pesan');

        $this->assertSame($this->ids($admin1, $admin2), $this->recipients('ml.retrain'));
    }

    public function test_send_to_role_can_be_limited_to_one_department(): void
    {
        $pelayanan = $this->pic('Kasi Pelayanan');
        $this->pic('Kasi Pemerintahan');

        NotificationService::notifyPicDepartment('Kasi Pelayanan', 'ticket.new', 'Judul', 'Pesan');

        $this->assertSame($this->ids($pelayanan), $this->recipients('ticket.new'));
    }

    public function test_send_to_role_skips_deactivated_accounts(): void
    {
        $active = $this->admin();
        $this->admin()->setActive(false);

        NotificationService::sendToAdmins('ml.retrain', 'Judul', 'Pesan');

        $this->assertSame($this->ids($active), $this->recipients('ml.retrain'));
    }

    public function test_send_to_role_never_notifies_the_user_who_acted(): void
    {
        $actor = $this->admin();
        $other = $this->admin();
        $this->actingAs($actor);

        NotificationService::sendToAdmins('ml.retrain', 'Judul', 'Pesan');

        $this->assertSame($this->ids($other), $this->recipients('ml.retrain'));
    }

    public function test_send_to_role_with_nobody_to_notify_stores_nothing(): void
    {
        NotificationService::sendToKepalaDesa('sla.overdue', 'Judul', 'Pesan');

        $this->assertDatabaseCount('app_notifications', 0);
    }

    public function test_send_to_kepala_desa_is_urgent_by_default(): void
    {
        $kepala = $this->kepalaDesa();

        NotificationService::sendToKepalaDesa('sla.overdue', 'Judul', 'Pesan');

        $this->assertSame('urgent', $this->notificationFor($kepala, 'sla.overdue')->priority);
    }

    // ── onTicketCreated ─────────────────────────────────────────────────

    // UAT G10 (2026-11-22): the predicted department is only the AI's guess
    // until the admin approves it — PIC staff are told at approval, not here
    public function test_new_ticket_notifies_only_the_admins(): void
    {
        $admin = $this->admin();
        $this->pic('Kasi Pelayanan');
        $this->pic('Kasi Pemerintahan');
        $this->kepalaDesa();
        $ticket = $this->routedTicket();

        NotificationService::onTicketCreated($ticket);

        $this->assertSame($this->ids($admin), $this->recipients('ticket.new'));

        $forAdmin = $this->notificationFor($admin, 'ticket.new');
        $this->assertSame("Tiket Baru #{$ticket->id}", $forAdmin->title);
        $this->assertSame("/admin/tickets/{$ticket->id}", $forAdmin->link);
        $this->assertSame($ticket->id, $forAdmin->ticket_id);
        $this->assertStringContainsString('[SEDANG] Lampu jalan mati', $forAdmin->message);
    }

    public function test_darurat_ticket_is_flagged_urgent(): void
    {
        $admin = $this->admin();
        $this->pic();

        NotificationService::onTicketCreated($this->routedTicket(priority: 'darurat'));

        $forAdmin = $this->notificationFor($admin, 'ticket.new');
        $this->assertSame('urgent', $forAdmin->priority);
        $this->assertStringContainsString('[DARURAT]', $forAdmin->message);
    }

    public function test_when_ml_was_down_only_admins_are_told_and_asked_to_assign_a_pic(): void
    {
        $admin = $this->admin();
        $this->pic();

        NotificationService::onTicketCreated($this->ticket());

        $this->assertSame($this->ids($admin), $this->recipients('ticket.new'));
        $message = $this->notificationFor($admin, 'ticket.new')->message;
        $this->assertStringContainsString('[SEDANG]', $message);
        $this->assertStringContainsString('ML tidak tersedia', $message);
    }

    public function test_walk_in_ticket_is_labelled_for_admins(): void
    {
        $admin = $this->admin();
        $ticket = $this->routedTicket(['source' => 'walkin']);

        NotificationService::onTicketCreated($ticket);

        $this->assertSame("Tiket Baru #{$ticket->id} (walk-in)", $this->notificationFor($admin, 'ticket.new')->title);
    }

    // ── onTicketApproved ────────────────────────────────────────────────

    public function test_approval_notifies_the_pic_and_the_owner_but_no_one_is_escalated(): void
    {
        $pic = $this->pic();
        $villager = $this->villager();
        $this->kepalaDesa();
        $this->pic('Sekretaris Desa');
        $ticket = $this->routedTicket(['user_id' => $villager->id]);

        NotificationService::onTicketApproved($ticket);

        $this->assertSame($this->ids($pic), $this->recipients('ticket.assigned'));
        $this->assertSame([], $this->recipients('ticket.escalated'));
        $this->assertSame('normal', $this->notificationFor($pic, 'ticket.assigned')->priority);

        $forVillager = $this->notificationFor($villager, 'ticket.received');
        $this->assertSame("/my-reports/{$ticket->id}", $forVillager->link);
        $this->assertStringContainsString('Lampu jalan mati', $forVillager->message);
    }

    public function test_admin_pic_override_beats_the_predicted_department(): void
    {
        $predicted = $this->pic('Kasi Pelayanan');
        $overridden = $this->pic('Kasi Kesejahteraan');
        $ticket = $this->ticket([], [
            'predicted_pic' => 'Kasi Pelayanan',
            'admin_pic' => 'Kasi Kesejahteraan',
        ]);

        NotificationService::onTicketApproved($ticket);

        $this->assertSame($this->ids($overridden), $this->recipients('ticket.assigned'));
        $this->assertNotContains($predicted->id, $this->recipients('ticket.assigned'));
    }

    public function test_darurat_escalation_reaches_kepala_desa(): void
    {
        $pic = $this->pic();
        $kepala = $this->kepalaDesa();
        $this->pic('Sekretaris Desa');
        $ticket = $this->routedTicket(['escalated_to' => 'kepala_desa'], 'darurat');

        NotificationService::onTicketApproved($ticket);

        $this->assertSame($this->ids($kepala), $this->recipients('ticket.escalated'));
        $escalation = $this->notificationFor($kepala, 'ticket.escalated');
        $this->assertSame('urgent', $escalation->priority);
        $this->assertSame("/pic/tickets/{$ticket->id}", $escalation->link);
        $this->assertSame('high', $this->notificationFor($pic, 'ticket.assigned')->priority);
    }

    public function test_tinggi_escalation_reaches_the_sekretaris_desa(): void
    {
        $sekdes = $this->pic('Sekretaris Desa');
        $this->kepalaDesa();
        $ticket = $this->routedTicket(['escalated_to' => 'sekretaris_desa'], 'tinggi');

        NotificationService::onTicketApproved($ticket);

        $this->assertSame($this->ids($sekdes), $this->recipients('ticket.escalated'));
        $this->assertSame('high', $this->notificationFor($sekdes, 'ticket.escalated')->priority);
    }

    public function test_approval_of_a_walk_in_without_an_account_notifies_no_villager(): void
    {
        $this->villager();

        NotificationService::onTicketApproved($this->routedTicket(['user_phone' => '081234567890']));

        $this->assertSame([], $this->recipients('ticket.received'));
    }

    public function test_approval_skips_a_deactivated_owner(): void
    {
        $villager = $this->villager();
        $ticket = $this->routedTicket(['user_id' => $villager->id]);
        $villager->setActive(false);

        NotificationService::onTicketApproved($ticket);

        $this->assertSame([], $this->recipients('ticket.received'));
    }

    public function test_only_a_villager_owner_gets_the_villager_notification(): void
    {
        $staff = $this->pic('Kasi Pemerintahan');

        NotificationService::onTicketApproved($this->routedTicket(['user_id' => $staff->id]));

        $this->assertSame([], $this->recipients('ticket.received'));
    }

    // ── onTicketResolved ────────────────────────────────────────────────

    public function test_resolved_ticket_asks_its_owner_for_a_rating(): void
    {
        $owner = $this->villager();
        $this->villager();
        $this->admin();
        $ticket = $this->ticket(['user_id' => $owner->id]);

        NotificationService::onTicketResolved($ticket);

        $this->assertSame($this->ids($owner), $this->recipients('ticket.resolved'));
        $notification = $this->notificationFor($owner, 'ticket.resolved');
        $this->assertSame("/my-reports/{$ticket->id}", $notification->link);
        $this->assertStringContainsString('penilaian', $notification->message);
    }

    public function test_resolved_ticket_without_an_owner_notifies_nobody(): void
    {
        $this->villager();

        NotificationService::onTicketResolved($this->ticket());

        $this->assertDatabaseCount('app_notifications', 0);
    }

    // ── onSlaWarning ────────────────────────────────────────────────────

    public function test_sla_at_risk_notifies_pic_and_admins_but_not_kepala_desa(): void
    {
        $admin = $this->admin();
        $pic = $this->pic();
        $this->kepalaDesa();
        $ticket = $this->routedTicket(['status' => 'in_progress', 'sla_deadline' => now()->addHours(2)->addMinutes(30)]);

        NotificationService::onSlaWarning($ticket, 'at_risk');

        $this->assertSame($this->ids($admin, $pic), $this->recipients('sla.at_risk'));
        $this->assertSame([], $this->recipients('sla.overdue'));

        $forPic = $this->notificationFor($pic, 'sla.at_risk');
        $this->assertSame('SLA Hampir Habis', $forPic->title);
        $this->assertSame('high', $forPic->priority);
        $this->assertSame("/pic/tickets/{$ticket->id}", $forPic->link);
        $this->assertStringContainsString('sisa 2 jam', $forPic->message);
        $this->assertSame("/admin/tickets/{$ticket->id}", $this->notificationFor($admin, 'sla.at_risk')->link);
    }

    public function test_sla_overdue_also_notifies_kepala_desa_as_urgent(): void
    {
        $admin = $this->admin();
        $pic = $this->pic();
        $kepala = $this->kepalaDesa();
        $ticket = $this->routedTicket(['status' => 'in_progress', 'sla_deadline' => now()->subHours(3)]);

        NotificationService::onSlaWarning($ticket, 'overdue');

        $this->assertSame($this->ids($admin, $pic, $kepala), $this->recipients('sla.overdue'));
        $this->assertSame('SLA Terlampaui', $this->notificationFor($pic, 'sla.overdue')->title);
        $this->assertSame('urgent', $this->notificationFor($pic, 'sla.overdue')->priority);
        $this->assertStringContainsString('terlambat', $this->notificationFor($admin, 'sla.overdue')->message);
        $this->assertSame('urgent', $this->notificationFor($kepala, 'sla.overdue')->priority);
    }

    public function test_kepala_desa_gets_no_link_to_a_ticket_they_cannot_open(): void
    {
        $kepala = $this->kepalaDesa();
        $ticket = $this->routedTicket(['sla_deadline' => now()->subHour()]);

        NotificationService::onSlaWarning($ticket, 'overdue');

        $this->assertNull($this->notificationFor($kepala, 'sla.overdue')->link);
    }

    public function test_kepala_desa_gets_a_link_when_the_ticket_is_escalated_to_them(): void
    {
        $kepala = $this->kepalaDesa();
        $ticket = $this->routedTicket(['status' => 'in_progress', 'sla_deadline' => now()->subHour(), 'escalated_to' => 'kepala_desa']);

        NotificationService::onSlaWarning($ticket, 'overdue');

        $this->assertSame("/pic/tickets/{$ticket->id}", $this->notificationFor($kepala, 'sla.overdue')->link);
    }

    public function test_sla_warning_without_a_pic_still_reaches_admins(): void
    {
        $admin = $this->admin();
        $this->pic();

        NotificationService::onSlaWarning($this->ticket(['sla_deadline' => now()->addHour()]), 'at_risk');

        $this->assertSame($this->ids($admin), $this->recipients('sla.at_risk'));
    }

    public function test_sla_warning_on_a_ticket_not_yet_approved_skips_the_pic(): void
    {
        $admin = $this->admin();
        $this->pic('Kasi Pelayanan');
        $kepala = $this->kepalaDesa();
        $ticket = $this->routedTicket(['status' => 'open', 'sla_deadline' => now()->subHour()]);

        NotificationService::onSlaWarning($ticket, 'overdue');

        $this->assertSame($this->ids($admin, $kepala), $this->recipients('sla.overdue'));
    }

    // ── ML retrain ──────────────────────────────────────────────────────

    public function test_retrain_notifies_admins_with_the_trigger_and_ticket_count(): void
    {
        $admin = $this->admin();
        $this->pic();

        NotificationService::onRetrainTriggered(120, 'manual');

        $this->assertSame($this->ids($admin), $this->recipients('ml.retrain'));
        $notification = $this->notificationFor($admin, 'ml.retrain');
        $this->assertStringContainsString('(manual)', $notification->message);
        $this->assertStringContainsString('120', $notification->message);
        $this->assertSame('/admin/ml-settings', $notification->link);
    }

    public function test_labelled_ticket_count_includes_approved_and_overridden_only(): void
    {
        foreach (['approved', 'overridden', 'overridden', 'pending'] as $status) {
            MlPrediction::create(['ticket_id' => $this->ticket()->id, 'status' => $status]);
        }

        $this->assertSame(3, NotificationService::labelledTicketCount());
    }

    // ── Failures must not break ticket handling ─────────────────────────

    public function test_a_notification_failure_is_logged_not_thrown(): void
    {
        $owner = $this->villager();
        $ticket = $this->ticket(['user_id' => $owner->id]);
        Notification::creating(fn () => throw new RuntimeException('database down'));
        Log::spy();

        NotificationService::onTicketResolved($ticket);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message) => str_contains($message, 'onTicketResolved')
                && str_contains($message, 'database down'));
    }

    public function test_plain_send_does_not_swallow_errors(): void
    {
        $user = $this->villager();
        Notification::creating(fn () => throw new RuntimeException('database down'));

        $this->expectException(RuntimeException::class);

        $this->send($user);
    }

    // ── Read state ──────────────────────────────────────────────────────

    public function test_unread_count_is_per_user_and_ignores_read_notifications(): void
    {
        $user = $this->villager();
        $other = $this->villager();
        $this->send($user);
        $this->send($user);
        $this->send($other);
        Notification::where('user_id', $user->id)->first()->update(['is_read' => true]);

        $this->assertSame(1, NotificationService::unreadCount($user->id));
        $this->assertSame(1, NotificationService::unreadCount($other->id));
    }

    public function test_mark_read_marks_only_that_notification(): void
    {
        $user = $this->villager();
        $this->send($user);
        $this->send($user);
        $target = Notification::where('user_id', $user->id)->first();

        NotificationService::markRead($target->id, $user->id);

        $this->assertTrue($target->fresh()->is_read);
        $this->assertSame(1, NotificationService::unreadCount($user->id));
    }

    public function test_a_user_cannot_mark_someone_elses_notification_as_read(): void
    {
        $owner = $this->villager();
        $intruder = $this->villager();
        $this->send($owner);
        $target = Notification::where('user_id', $owner->id)->first();

        NotificationService::markRead($target->id, $intruder->id);

        $this->assertFalse($target->fresh()->is_read);
    }

    public function test_mark_all_read_affects_only_that_user(): void
    {
        $user = $this->villager();
        $other = $this->villager();
        $this->send($user);
        $this->send($user);
        $this->send($other);

        NotificationService::markAllRead($user->id);

        $this->assertSame(0, NotificationService::unreadCount($user->id));
        $this->assertSame(1, NotificationService::unreadCount($other->id));
    }
}
