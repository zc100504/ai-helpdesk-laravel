<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Chat with Sari (/chat): public page, message handling and validation,
 * the Python /query call, the report suggestion freezing the chat and
 * who may reopen a chat.
 */
class ChatTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    private function sariAnswers(array $body = []): void
    {
        Http::fake(['rag.test/query' => Http::response([
            'answer' => 'Kantor desa buka Senin sampai Jumat, pukul 08.00–15.00.',
            'confidence' => 0.92,
            'suggest_ticket' => false,
            'clarification' => null,
            'sources' => ['jam-layanan.pdf'],
            ...$body,
        ])]);
    }

    public function test_guests_can_open_the_chat(): void
    {
        $this->get(route('chat.index'))->assertOk();

        $this->assertSame(1, Conversation::count());
        $this->assertNull(Conversation::sole()->user_id);
    }

    // UAT OBS-2 (2026-11-22): a way back to the landing page besides the logo
    public function test_the_chat_sidebar_links_back_to_the_landing_page(): void
    {
        $home = 'href="' . route('home') . '" aria-label="Beranda" data-nav="home"';

        $this->get(route('chat.index'))->assertOk()->assertSee($home, false);
        $this->actingAs($this->villager())->get(route('chat.index'))->assertOk()->assertSee($home, false);
    }

    public function test_a_message_is_answered_by_sari_and_both_are_saved(): void
    {
        $this->sariAnswers();

        $this->postJson(route('chat.send'), ['message' => 'Jam berapa kantor desa buka?'])
            ->assertOk()
            ->assertJson([
                'message' => 'Kantor desa buka Senin sampai Jumat, pukul 08.00–15.00.',
                'suggest_ticket' => false,
            ]);

        $this->assertSame(['user', 'assistant'], Message::orderBy('id')->pluck('role')->all());
        Http::assertSent(fn ($request) => $request->url() === 'http://rag.test/query'
            && $request['message'] === 'Jam berapa kantor desa buka?'
            && $request['attempt'] === 1);
    }

    public function test_signed_in_villagers_chats_belong_to_their_account(): void
    {
        $this->sariAnswers();
        $villager = $this->villager();

        $this->actingAs($villager)->postJson(route('chat.send'), ['message' => 'Jam berapa kantor desa buka?'])->assertOk();

        $this->assertSame($villager->id, Conversation::sole()->user_id);
    }

    public function test_html_is_stripped_and_script_injection_is_rejected(): void
    {
        $this->sariAnswers();

        $this->postJson(route('chat.send'), ['message' => '<b>Halo</b> Sari, apa kabar?'])->assertOk();
        $this->assertSame('Halo Sari, apa kabar?', Message::where('role', 'user')->value('content'));

        foreach (['<script>alert(1)</script>', 'javascript:alert(1)', '<img src=x onerror=alert(1)>'] as $attack) {
            $this->postJson(route('chat.send'), ['message' => $attack])->assertUnprocessable();
        }
        $this->assertSame(1, Message::where('role', 'user')->count());
    }

    public function test_empty_and_overlong_messages_are_rejected(): void
    {
        Http::fake();

        $this->postJson(route('chat.send'), ['message' => ''])->assertUnprocessable();
        $this->postJson(route('chat.send'), ['message' => str_repeat('a', 1001)])->assertUnprocessable();
        $this->postJson(route('chat.send'), ['message' => '<p></p>'])->assertUnprocessable();

        Http::assertNothingSent();
        $this->assertSame(0, Message::count());
    }

    public function test_sari_still_answers_politely_when_the_ai_service_is_down(): void
    {
        Http::fake(['rag.test/query' => Http::failedConnection()]);

        $this->postJson(route('chat.send'), ['message' => 'Jam berapa kantor desa buka?'])
            ->assertOk()
            ->assertJsonPath('suggest_ticket', false)
            ->assertJsonPath('message', 'Layanan AI tidak dapat dihubungi. Silakan coba lagi sebentar.');
    }

    public function test_a_report_suggestion_freezes_the_chat(): void
    {
        $this->sariAnswers(['suggest_ticket' => true, 'confidence' => 0.2]);

        $this->postJson(route('chat.send'), ['message' => 'Jalan di depan rumah saya rusak parah'])
            ->assertOk()->assertJsonPath('suggest_ticket', true);
        $this->assertSame('escalated', Conversation::sole()->status);

        $this->postJson(route('chat.send'), ['message' => 'Halo, masih di sana?'])
            ->assertStatus(409)->assertJsonPath('frozen', true);
        $this->assertSame(1, Message::where('role', 'user')->count());
        Http::assertSentCount(1);
    }

    public function test_low_confidence_answers_raise_the_attempt_count(): void
    {
        $this->sariAnswers(['confidence' => 0.3]);

        foreach (range(1, 3) as $_) {
            $this->postJson(route('chat.send'), ['message' => 'Bagaimana cara mengurus surat pindah?'])->assertOk();
        }

        $this->assertSame([1, 2, 3], Message::where('role', 'user')->orderBy('id')->pluck('attempt')->all());
    }

    /**
     * DO7: when Gemini stays rate-limited, the Python service answers with a
     * "Sari sedang sibuk" reply and confidence null. That turn must neither
     * count towards the report suggestion nor reset the count.
     */
    public function test_a_busy_reply_neither_counts_nor_resets_the_attempt_count(): void
    {
        $low = ['answer' => null, 'confidence' => 0.4, 'clarification' => 'Di mana lokasinya?', 'suggest_ticket' => false];
        $busy = ['answer' => 'Maaf, Sari sedang sibuk melayani banyak pertanyaan.', 'confidence' => null,
                 'clarification' => null, 'suggest_ticket' => false];
        Http::fake(['rag.test/query' => Http::sequence()
            ->push([...$low, 'sources' => []])
            ->push([...$busy, 'sources' => []])
            ->push([...$low, 'sources' => []])]);

        foreach (['Got di depan rumah saya tersumbat', 'Banjar Tengah, gang samping warung', 'Sudah tiga hari'] as $text) {
            $this->postJson(route('chat.send'), ['message' => $text])->assertOk();
        }

        // 1st low → attempt 1; busy reply skipped → the 3rd message is attempt 2
        $this->assertSame([1, 2, 2], Message::where('role', 'user')->orderBy('id')->pluck('attempt')->all());
        $this->assertNull(Message::where('role', 'assistant')->orderBy('id')->skip(1)->value('confidence'));
    }

    public function test_new_chat_starts_a_fresh_conversation(): void
    {
        $this->get(route('chat.index'));
        $this->get(route('chat.reset'))->assertRedirect(route('chat.index'));
        $this->get(route('chat.index'));

        $this->assertSame(2, Conversation::count());
    }

    public function test_villager_can_reopen_their_own_chat_but_not_someone_elses(): void
    {
        $me = $this->villager();
        $mine = $this->conversation($me, ['Pertanyaan saya']);
        $theirs = $this->conversation($this->villager(), ['Pertanyaan orang lain']);

        $this->actingAs($me)->get(route('chat.open', $mine))->assertRedirect(route('chat.index'));
        $this->actingAs($me)->get(route('chat.open', $theirs))->assertNotFound();
    }

    public function test_guest_cannot_open_another_browsers_guest_chat(): void
    {
        $guestChat = $this->conversation(null, ['Chat tamu lain']);

        $this->get(route('chat.open', $guestChat))->assertNotFound();
    }
}
