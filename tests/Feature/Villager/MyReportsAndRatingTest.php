<?php

namespace Tests\Feature\Villager;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * My Reports, the ticket status page and the 1–5 rating. Ownership is
 * tickets.user_id only — a matching phone number never grants access.
 */
class MyReportsAndRatingTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    // ── My Reports ───────────────────────────

    public function test_my_reports_lists_only_the_villagers_own_tickets(): void
    {
        $me = $this->villager();
        $mine = $this->ticket(['user_id' => $me->id, 'subject' => 'Laporan saya']);
        $this->ticket(['user_id' => $this->villager()->id, 'subject' => 'Laporan orang lain']);
        $this->ticket(['user_id' => null, 'user_phone' => $me->phone, 'subject' => 'Walk-in belum ditautkan']);

        $response = $this->actingAs($me)->get(route('my.reports'))->assertOk();

        $this->assertSame([$mine->id], $response->viewData('tickets')->pluck('id')->all());
    }

    public function test_villager_can_open_their_own_ticket(): void
    {
        $me = $this->villager();
        $ticket = $this->ticket(['user_id' => $me->id]);

        $this->actingAs($me)->get(route('my.reports.show', $ticket))
            ->assertOk()
            ->assertSee($ticket->subject);
    }

    public function test_villager_cannot_open_someone_elses_ticket(): void
    {
        $ticket = $this->ticket(['user_id' => $this->villager()->id]);

        $this->actingAs($this->villager())->get(route('my.reports.show', $ticket))->assertForbidden();
    }

    public function test_same_phone_number_does_not_grant_access_to_an_unlinked_ticket(): void
    {
        $me = $this->villager(['phone' => '081234567890']);
        $ticket = $this->ticket(['user_id' => null, 'user_phone' => '081234567890']);

        $this->actingAs($me)->get(route('my.reports.show', $ticket))->assertForbidden();
    }

    public function test_guests_must_sign_in_to_see_reports(): void
    {
        $this->get(route('my.reports'))->assertRedirect(route('login'));
    }

    // ── Rating ───────────────────────────────

    public function test_owner_can_rate_a_resolved_ticket_once(): void
    {
        $me = $this->villager();
        $ticket = $this->ticket(['user_id' => $me->id, 'status' => 'resolved', 'resolved_at' => now()]);

        $this->actingAs($me)->post(route('tickets.rate', $ticket), ['rating' => 5, 'rating_comment' => 'Cepat sekali'])
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(5, $ticket->rating);
        $this->assertSame('Cepat sekali', $ticket->rating_comment);
        $this->assertNotNull($ticket->rated_at);

        $this->actingAs($me)->post(route('tickets.rate', $ticket), ['rating' => 1])
            ->assertSessionHas('error');
        $this->assertSame(5, $ticket->fresh()->rating);
    }

    public function test_open_tickets_cannot_be_rated(): void
    {
        $me = $this->villager();
        $ticket = $this->ticket(['user_id' => $me->id, 'status' => 'in_progress']);

        $this->actingAs($me)->post(route('tickets.rate', $ticket), ['rating' => 4])->assertSessionHas('error');

        $this->assertNull($ticket->fresh()->rating);
    }

    public function test_only_the_owner_can_rate(): void
    {
        $ticket = $this->ticket(['user_id' => $this->villager()->id, 'status' => 'resolved', 'resolved_at' => now()]);

        $this->actingAs($this->villager())->post(route('tickets.rate', $ticket), ['rating' => 1])->assertForbidden();

        $this->assertNull($ticket->fresh()->rating);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $me = $this->villager();
        $ticket = $this->ticket(['user_id' => $me->id, 'status' => 'resolved', 'resolved_at' => now()]);

        foreach ([0, 6, 'lima', null] as $bad) {
            $this->actingAs($me)->post(route('tickets.rate', $ticket), ['rating' => $bad])->assertSessionHasErrors('rating');
        }
        $this->assertNull($ticket->fresh()->rating);
    }

    public function test_rating_comment_is_stripped_of_html(): void
    {
        $me = $this->villager();
        $ticket = $this->ticket(['user_id' => $me->id, 'status' => 'closed', 'resolved_at' => now()]);

        $this->actingAs($me)->post(route('tickets.rate', $ticket), [
            'rating' => 4,
            'rating_comment' => '<script>alert(1)</script>Bagus',
        ]);

        $this->assertSame('alert(1)Bagus', $ticket->fresh()->rating_comment);
    }

    public function test_rating_messages_are_bilingual(): void
    {
        $me = $this->villager();
        $ticket = $this->ticket(['user_id' => $me->id, 'status' => 'resolved', 'resolved_at' => now()]);

        $this->actingAs($me)->post(route('tickets.rate', $ticket), ['rating' => 5])
            ->assertSessionHas('success', ['en' => 'Thank you for your feedback!', 'id' => 'Terima kasih atas penilaian Anda!']);

        $this->actingAs($me)->get(route('my.reports.show', $ticket))->assertOk(); // flash shown and consumed
        $this->actingAs($me)->post(route('tickets.rate', $ticket), ['rating' => 4]);
        $this->actingAs($me)->get(route('my.reports.show', $ticket))
            ->assertSee('data-en="You have already rated this report."', false)
            ->assertSee('data-id="Anda sudah memberi nilai untuk laporan ini."', false);
    }

    public function test_rating_validation_message_follows_the_ui_language(): void
    {
        $me = $this->villager();
        $ticket = $this->ticket(['user_id' => $me->id, 'status' => 'resolved', 'resolved_at' => now()]);

        $this->actingAs($me)->post(route('tickets.rate', $ticket), ['rating' => 9])
            ->assertSessionHasErrors(['rating' => 'Pilih nilai 1 sampai 5 bintang.']);
        $this->actingAs($me)->withSession(['locale' => 'en'])->post(route('tickets.rate', $ticket), ['rating' => 9])
            ->assertSessionHasErrors(['rating' => 'Choose a rating from 1 to 5 stars.']);
    }
}
