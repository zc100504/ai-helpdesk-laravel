<?php

namespace Tests\Feature\Pic;

use App\Models\AuditLog;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * PIC / Kepala Desa side: who sees which tickets, resolving a ticket,
 * status changes and the personal "Tiket Diselesaikan" page.
 */
class PicWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    private const NOTES = 'Lampu sudah diganti oleh petugas desa.';

    protected function setUp(): void
    {
        parent::setUp();
        // Resolving syncs the resolution to the knowledge base after the response
        Http::fake(['rag.test/resolve-sync' => Http::response(['synced' => true, 'drive' => 'uploaded'])]);
    }

    // ── Who sees what ────────────────────────

    // Approved tickets (status in_progress); "open" = not approved yet, see below
    private const APPROVED = ['status' => 'in_progress'];

    public function test_pic_sees_only_their_departments_tickets(): void
    {
        $pic = $this->pic('Kasi Pelayanan');
        $mine = $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Pelayanan']);
        $movedToMe = $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Kesejahteraan', 'admin_pic' => 'Kasi Pelayanan']);
        $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Pelayanan', 'admin_pic' => 'Kasi Pemerintahan']); // moved away
        $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Kesejahteraan']);

        $ids = $this->actingAs($pic)->get(route('pic.tickets.index'))->assertOk()
            ->viewData('tickets')->pluck('id')->sort()->values()->all();

        $this->assertSame([$mine->id, $movedToMe->id], $ids);
    }

    // UAT E02 (2026-11-22): a ticket the admin hasn't approved isn't assigned yet
    public function test_pic_does_not_see_tickets_the_admin_has_not_approved(): void
    {
        $pic = $this->pic('Kasi Pelayanan');
        $approved = $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Pelayanan']);
        $waiting = $this->ticket(['status' => 'open'], ['predicted_pic' => 'Kasi Pelayanan']);

        $response = $this->actingAs($pic)->get(route('pic.tickets.index'))->assertOk();

        $this->assertSame([$approved->id], $response->viewData('tickets')->pluck('id')->all());
        $this->assertSame(1, $response->viewData('counts')['all']);
        $this->actingAs($pic)->get(route('pic.tickets.show', $waiting))->assertForbidden();
    }

    public function test_pic_cannot_open_another_departments_ticket(): void
    {
        $ticket = $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Kesejahteraan']);

        $this->actingAs($this->pic('Kasi Pelayanan'))->get(route('pic.tickets.show', $ticket))->assertForbidden();
    }

    public function test_pic_can_open_their_departments_ticket(): void
    {
        $ticket = $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Pelayanan']);

        $this->actingAs($this->pic('Kasi Pelayanan'))->get(route('pic.tickets.show', $ticket))->assertOk()->assertSee($ticket->subject);
    }

    public function test_kepala_desa_sees_only_tickets_escalated_to_them(): void
    {
        $kepala = $this->kepalaDesa();
        $escalated = $this->ticket(['escalated_to' => 'kepala_desa', ...self::APPROVED], ['predicted_priority' => 'darurat']);
        $other = $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Pelayanan']);

        $ids = $this->actingAs($kepala)->get(route('pic.tickets.index'))->viewData('tickets')->pluck('id')->all();

        $this->assertSame([$escalated->id], $ids);
        $this->actingAs($kepala)->get(route('pic.tickets.show', $other))->assertForbidden();
    }

    public function test_sekretaris_desa_also_sees_tinggi_escalations(): void
    {
        $sekdes = $this->pic('Sekretaris Desa');
        $own = $this->ticket(self::APPROVED, ['predicted_pic' => 'Sekretaris Desa']);
        $escalated = $this->ticket(['escalated_to' => 'sekretaris_desa', ...self::APPROVED], ['predicted_pic' => 'Kasi Pelayanan', 'predicted_priority' => 'tinggi']);
        $this->ticket(self::APPROVED, ['predicted_pic' => 'Kasi Pelayanan']);

        $ids = $this->actingAs($sekdes)->get(route('pic.tickets.index'))->viewData('tickets')->pluck('id')->sort()->values()->all();

        $this->assertSame([$own->id, $escalated->id], $ids);
    }

    // ── Resolve ──────────────────────────────

    public function test_resolving_records_who_when_and_how_and_tells_the_villager(): void
    {
        $pic = $this->pic('Kasi Pelayanan');
        $owner = $this->villager();
        $ticket = $this->ticket(['status' => 'in_progress', 'user_id' => $owner->id, 'sla_deadline' => now()->addDay()]);

        $this->actingAs($pic)->post(route('pic.tickets.resolve', $ticket), ['resolution_notes' => self::NOTES])
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertSame($pic->id, $ticket->resolved_by);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertSame(self::NOTES, $ticket->resolution_notes);
        $this->assertFalse($ticket->sla_breached);
        $this->assertTrue(AuditLog::where(['action' => 'ticket.resolved', 'target_id' => $ticket->id])->exists());
        $this->assertDatabaseHas('app_notifications', ['user_id' => $owner->id, 'ticket_id' => $ticket->id]);
    }

    public function test_resolving_after_the_deadline_is_marked_as_late(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress', 'sla_deadline' => now()->subHour()]);

        $this->actingAs($this->pic())->post(route('pic.tickets.resolve', $ticket), ['resolution_notes' => self::NOTES]);

        $this->assertTrue($ticket->fresh()->sla_breached);
    }

    public function test_resolution_notes_need_at_least_ten_characters(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress']);

        $this->actingAs($this->pic())->post(route('pic.tickets.resolve', $ticket), ['resolution_notes' => 'Selesai'])
            ->assertSessionHasErrors('resolution_notes');

        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    public function test_pic_cannot_resolve_another_departments_ticket(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress'], ['predicted_pic' => 'Kasi Kesejahteraan']);

        $this->actingAs($this->pic('Kasi Pelayanan'))
            ->post(route('pic.tickets.resolve', $ticket), ['resolution_notes' => self::NOTES])
            ->assertForbidden();

        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    public function test_resolution_is_sent_to_the_knowledge_base(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress']);

        $this->actingAs($this->pic())->post(route('pic.tickets.resolve', $ticket), ['resolution_notes' => self::NOTES]);

        Http::assertSent(fn ($request) => $request->url() === 'http://rag.test/resolve-sync'
            && $request['ticket_id'] === (string) $ticket->id
            && $request['pic'] === 'Kasi Pelayanan');
        $this->assertNotNull($ticket->fresh()->kb_synced_at);
    }

    // ── Status ───────────────────────────────

    public function test_pic_can_put_a_ticket_on_hold(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress']);

        $this->actingAs($this->pic())->post(route('pic.tickets.status', $ticket), ['status' => 'Ditangguhkan'])
            ->assertSessionHas('success');

        $this->assertSame('Ditangguhkan', $ticket->fresh()->status);
    }

    public function test_status_change_to_resolved_needs_notes(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress']);

        $this->actingAs($this->pic())->post(route('pic.tickets.status', $ticket), ['status' => 'resolved'])
            ->assertSessionHasErrors('resolution_notes');

        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    public function test_pic_cannot_set_an_unknown_or_admin_only_status(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress']);

        foreach (['open', 'closed', 'hacked'] as $status) {
            $this->actingAs($this->pic())->post(route('pic.tickets.status', $ticket), ['status' => $status])
                ->assertSessionHasErrors('status');
        }
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    // ── Tiket Diselesaikan ───────────────────

    public function test_resolved_page_shows_only_tickets_this_pic_resolved_and_their_rating(): void
    {
        $me = $this->pic('Kasi Pelayanan');
        $colleague = $this->pic('Kasi Pelayanan');
        $this->ticket(['status' => 'resolved', 'resolved_by' => $me->id, 'resolved_at' => now(), 'rating' => 5]);
        $this->ticket(['status' => 'resolved', 'resolved_by' => $me->id, 'resolved_at' => now(), 'rating' => 3]);
        $this->ticket(['status' => 'resolved', 'resolved_by' => $colleague->id, 'resolved_at' => now(), 'rating' => 1]);

        $response = $this->actingAs($me)->get(route('pic.resolved'))->assertOk();

        $this->assertSame(2, $response->viewData('tickets')->total());
        $rating = $response->viewData('rating');
        $this->assertSame(2, $rating['total']);
        $this->assertSame(4.0, $rating['avg']);
        $this->assertSame([5 => 1, 4 => 0, 3 => 1, 2 => 0, 1 => 0], $rating['dist']);
    }

    // ── Before admin approval / after resolve ─

    public function test_pic_cannot_act_before_the_admin_approves(): void
    {
        $pic = $this->pic();
        $ticket = $this->ticket(['status' => 'open']);

        // Not assigned until approved (UAT E02): the PIC can't even open it
        $this->actingAs($pic)->get(route('pic.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($pic)->post(route('pic.tickets.resolve', $ticket), ['resolution_notes' => self::NOTES])
            ->assertForbidden();
        $this->actingAs($pic)->post(route('pic.tickets.status', $ticket), ['status' => 'Ditangguhkan'])
            ->assertForbidden();
        $this->actingAs($pic)->postJson(route('pic.tickets.ai-reply', $ticket))->assertForbidden();

        $this->assertSame('open', $ticket->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_finished_tickets_cannot_be_resolved_again(): void
    {
        $first = $this->pic();
        $ticket = $this->ticket(['status' => 'resolved', 'resolved_by' => $first->id, 'resolved_at' => now(), 'resolution_notes' => self::NOTES]);

        $this->actingAs($this->pic())->post(route('pic.tickets.resolve', $ticket), ['resolution_notes' => 'Diselesaikan ulang oleh orang lain.'])
            ->assertSessionHas('error');

        $this->assertSame($first->id, $ticket->fresh()->resolved_by);
    }

    public function test_status_changes_are_written_to_the_audit_log(): void
    {
        $pic = $this->pic();
        $ticket = $this->ticket(['status' => 'in_progress']);

        $this->actingAs($pic)->post(route('pic.tickets.status', $ticket), ['status' => 'Ditangguhkan']);
        $hold = AuditLog::where('action', 'ticket.status_updated')->sole();
        $this->assertSame(['status' => 'in_progress'], $hold->old_values);
        $this->assertSame(['status' => 'Ditangguhkan'], $hold->new_values);
        $this->assertSame($pic->id, $hold->user_id);

        $this->actingAs($pic)->post(route('pic.tickets.status', $ticket), ['status' => 'resolved', 'resolution_notes' => self::NOTES]);
        $resolved = AuditLog::where('action', 'ticket.resolved')->sole();
        $this->assertSame('Ditangguhkan', $resolved->old_values['status']);
        $this->assertSame(self::NOTES, $resolved->new_values['resolution_notes']);
    }

    public function test_saving_the_same_status_changes_nothing(): void
    {
        $ticket = $this->ticket(['status' => 'in_progress']);

        $this->actingAs($this->pic())->post(route('pic.tickets.status', $ticket), ['status' => 'in_progress'])
            ->assertSessionHas('info');

        $this->assertSame(0, AuditLog::count());
    }
}
