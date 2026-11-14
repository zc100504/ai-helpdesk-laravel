<?php

namespace Tests\Feature\Tickets;

use App\Models\Ticket;
use App\Services\SlaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Villager report flow: the form (/ticket/create, with or without a chat)
 * and the submit (/ticket/store). Ownership comes from the signed-in
 * account; a chat can only be attached by whoever may open it.
 */
class TicketSubmissionTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    private const PREDICTION = [
        'status' => 'success',
        'predicted_category' => 'Infrastruktur dan Inovasi Desa',
        'predicted_priority' => 'tinggi',
        'predicted_pic' => 'Kasi Pelayanan',
        'confidence_category' => 0.91,
        'confidence_priority' => 0.81,
        'confidence_pic' => 0.71,
    ];

    // ── Access ───────────────────────────────

    public function test_guests_are_sent_to_login_before_reporting(): void
    {
        $this->get(route('ticket.create'))->assertRedirect(route('login'));
        $this->post(route('ticket.store'), ['subject' => 'x', 'description' => 'y'])->assertRedirect(route('login'));
        $this->assertSame(0, Ticket::count());
    }

    public function test_staff_cannot_use_the_villager_report_form(): void
    {
        $this->actingAs($this->admin())->get(route('ticket.create'))->assertRedirect(route('admin.tickets.index'));
        $this->actingAs($this->pic())->get(route('ticket.create'))->assertRedirect(route('pic.tickets.index'));
    }

    // ── Form ─────────────────────────────────

    public function test_new_report_without_a_chat_is_blank_and_skips_the_ai(): void
    {
        Http::fake();

        $this->actingAs($this->villager())
            ->get(route('ticket.create'))
            ->assertOk()
            ->assertViewHas('subjectPrefill', '')
            ->assertViewHas('aiSummary', null)
            ->assertViewHas('conversationId', null);

        Http::assertNothingSent();
    }

    public function test_report_from_a_chat_is_prefilled_with_the_ai_summary_and_subject(): void
    {
        $villager = $this->villager();
        $chat = $this->conversation($villager, ['Lampu jalan di banjar saya mati', 'Baik, saya bantu.']);
        Http::fake(['rag.test/summarise' => Http::response([
            'status' => 'success',
            'summary' => 'Warga melaporkan lampu jalan mati di banjar.',
            'subject' => 'Lampu jalan banjar mati',
        ])]);

        $this->actingAs($villager)
            ->get(route('ticket.create', ['chat' => $chat->id]))
            ->assertOk()
            ->assertViewHas('subjectPrefill', 'Lampu jalan banjar mati')
            ->assertViewHas('aiSummary', 'Warga melaporkan lampu jalan mati di banjar.')
            ->assertViewHas('conversationId', $chat->id);

        Http::assertSent(fn ($request) => $request->url() === 'http://rag.test/summarise'
            && $request['language'] === 'id'
            && count($request['messages']) === 2);
    }

    public function test_report_form_falls_back_to_the_transcript_when_the_ai_is_down(): void
    {
        $villager = $this->villager();
        $chat = $this->conversation($villager, ['Jalan berlubang di depan pura', 'Terima kasih infonya.']);
        Http::fake(['rag.test/summarise' => Http::failedConnection()]);

        $response = $this->actingAs($villager)
            ->get(route('ticket.create', ['chat' => $chat->id]))
            ->assertOk()
            ->assertViewHas('aiSummary', null)
            ->assertViewHas('subjectPrefill', 'Jalan berlubang di depan pura');

        $this->assertStringContainsString('Warga: Jalan berlubang di depan pura', $response->viewData('descriptionPrefill'));
    }

    public function test_someone_elses_chat_cannot_be_opened_in_the_report_form(): void
    {
        $chat = $this->conversation($this->villager(), ['Data pribadi saya']);

        $this->actingAs($this->villager())
            ->get(route('ticket.create', ['chat' => $chat->id]))
            ->assertNotFound();
    }

    // ── Submit ───────────────────────────────

    public function test_report_is_owned_by_the_account_and_copies_its_contact_details(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]);
        $villager = $this->villager(['name' => 'Made Arta', 'phone' => '081111222333', 'email' => 'made@example.com']);

        $response = $this->actingAs($villager)->post(route('ticket.store'), [
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati sejak kemarin.',
        ]);

        $ticket = Ticket::sole();
        $response->assertRedirect(route('ticket.sent', $ticket));
        $this->assertSame($villager->id, $ticket->user_id);
        $this->assertSame('Made Arta', $ticket->user_name);
        $this->assertSame('081111222333', $ticket->user_phone);
        $this->assertSame('made@example.com', $ticket->user_email);
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->conversation_id);
    }

    public function test_sla_deadline_starts_from_the_predicted_priority(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]); // tinggi = 72 h

        $this->actingAs($this->villager())->post(route('ticket.store'), [
            'subject' => 'Banjir',
            'description' => 'Air masuk ke rumah warga.',
        ]);

        $ticket = Ticket::sole();
        $this->assertEquals(
            $ticket->created_at->copy()->addHours(SlaService::SLA_HOURS['tinggi'])->toDateTimeString(),
            $ticket->sla_deadline->toDateTimeString()
        );
    }

    public function test_report_from_a_chat_keeps_the_chat_and_its_history(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]);
        $villager = $this->villager();
        $chat = $this->conversation($villager, ['Lampu jalan mati', 'Silakan buat laporan.']);

        $this->actingAs($villager)->post(route('ticket.store'), [
            'subject' => 'Lampu jalan mati',
            'description' => 'Ringkasan dari chat.',
            'conversation_id' => $chat->id,
        ])->assertRedirect();

        $ticket = Ticket::sole();
        $this->assertSame($chat->id, $ticket->conversation_id);
        $this->assertCount(2, $ticket->chat_history);
        $this->assertSame('Lampu jalan mati', $ticket->chat_history[0]['content']);
    }

    public function test_someone_elses_chat_cannot_be_attached_to_a_report(): void
    {
        $chat = $this->conversation($this->villager(), ['Chat orang lain']);

        $this->actingAs($this->villager())->post(route('ticket.store'), [
            'subject' => 'Coba',
            'description' => 'Coba lampirkan chat orang lain.',
            'conversation_id' => $chat->id,
        ])->assertNotFound();

        $this->assertSame(0, Ticket::count());
    }

    public function test_subject_and_description_are_required(): void
    {
        $this->actingAs($this->villager())
            ->from(route('ticket.create'))
            ->post(route('ticket.store'), ['subject' => '', 'description' => ''])
            ->assertRedirect(route('ticket.create'))
            ->assertSessionHasErrors(['subject', 'description']);

        $this->assertSame(0, Ticket::count());
    }

    public function test_subject_longer_than_255_characters_is_rejected(): void
    {
        $this->actingAs($this->villager())
            ->post(route('ticket.store'), ['subject' => str_repeat('a', 256), 'description' => 'Isi laporan.'])
            ->assertSessionHasErrors('subject');
    }

    public function test_a_new_report_notifies_the_admins(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]);
        $admin = $this->admin();

        $this->actingAs($this->villager())->post(route('ticket.store'), [
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati.',
        ]);

        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id, 'ticket_id' => Ticket::sole()->id]);
    }

    // ── DEF-1 (UAT 2026-11-14): one chat = one report, no resend on refresh ──

    public function test_a_chat_can_only_become_one_report(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]);
        $villager = $this->villager();
        $chat = $this->conversation($villager, ['Lampu jalan mati', 'Silakan buat laporan.']);
        $form = ['subject' => 'Lampu jalan mati', 'description' => 'Ringkasan dari chat.', 'conversation_id' => $chat->id];

        $this->actingAs($villager)->post(route('ticket.store'), $form);
        $first = Ticket::sole();

        // Back to the chat, banner again, submit again (the UAT C02 steps)
        $this->actingAs($villager)->post(route('ticket.store'), $form)
            ->assertRedirect(route('my.reports.show', $first))
            ->assertSessionHas('success');

        $this->assertSame(1, Ticket::count(), 'no second report for the same chat');
    }

    public function test_opening_the_form_for_a_chat_already_reported_leads_to_that_report(): void
    {
        Http::fake();
        $villager = $this->villager();
        $chat = $this->conversation($villager, ['Lampu jalan mati']);
        $ticket = $this->ticket(['user_id' => $villager->id, 'conversation_id' => $chat->id]);

        $this->actingAs($villager)->get(route('ticket.create', ['chat' => $chat->id]))
            ->assertRedirect(route('my.reports.show', $ticket));

        Http::assertNothingSent(); // no AI summary for a chat already sent
    }

    public function test_refreshing_the_confirmation_does_not_send_the_report_again(): void
    {
        Http::fake(['rag.test/predict' => Http::response(self::PREDICTION)]);
        $villager = $this->villager();

        $this->actingAs($villager)->post(route('ticket.store'), [
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati.',
        ]);
        $ticket = Ticket::sole();

        // The confirmation is a normal page (GET): reloading it twice adds nothing
        $this->actingAs($villager)->get(route('ticket.sent', $ticket))->assertOk()->assertViewIs('ticket.confirmation');
        $this->actingAs($villager)->get(route('ticket.sent', $ticket))->assertOk();
        $this->assertSame(1, Ticket::count());
    }

    public function test_only_the_owner_sees_the_confirmation_page(): void
    {
        $ticket = $this->ticket(['user_id' => $this->villager()->id]);

        $this->actingAs($this->villager())->get(route('ticket.sent', $ticket))->assertNotFound();
    }

    public function test_chat_banner_links_to_the_report_once_it_was_sent(): void
    {
        $villager = $this->villager();
        $chat = $this->conversation($villager, ['Lampu jalan mati'], ['status' => 'escalated']);
        $ticket = $this->ticket(['user_id' => $villager->id, 'conversation_id' => $chat->id]);

        $this->actingAs($villager)->withSession(['chat_session_id' => $chat->session_id])
            ->get(route('chat.index'))
            ->assertOk()
            ->assertSee(route('my.reports.show', $ticket), false)
            ->assertDontSee(route('ticket.create', ['chat' => $chat->id]), false);
    }

    // ── DEF-2 / DEF-5: confirmation page ─────

    public function test_confirmation_is_indonesian_and_goes_back_where_the_report_started(): void
    {
        $villager = $this->villager();
        $manual = $this->ticket(['user_id' => $villager->id, 'conversation_id' => null]);
        $chat = $this->conversation($villager, ['Lampu jalan mati']);
        $fromChat = $this->ticket(['user_id' => $villager->id, 'conversation_id' => $chat->id]);

        $this->actingAs($villager)->get(route('ticket.sent', $manual))
            ->assertOk()
            ->assertSee('Laporan Anda sudah diterima')
            ->assertDontSee('Aduan')               // the old Malay wording
            ->assertSee(route('my.reports'), false)
            ->assertSee(route('my.reports.show', $manual), false)
            ->assertDontSee(route('chat.open', $chat->id), false);

        $this->actingAs($villager)->get(route('ticket.sent', $fromChat))
            ->assertOk()
            ->assertSee(route('chat.open', $chat->id), false);
    }
}
