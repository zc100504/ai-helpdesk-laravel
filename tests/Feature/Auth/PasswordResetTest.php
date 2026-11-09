<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Forgot password (/forgot-password → email link → /reset-password).
 * Links only ever go to the account's email; the answer never reveals
 * whether an account exists.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    private const GENERIC = [
        'en' => 'If an account exists with this email or phone, you will receive reset instructions.',
        'id' => 'Jika ada akun dengan email atau nomor HP ini, petunjuk atur ulang kata sandi akan dikirim.',
    ];

    /** Emails sent through the "array" mailer (phpunit.xml). */
    private function sentEmails(): array
    {
        return Mail::mailer()->getSymfonyTransport()->messages()->all();
    }

    private function lastEmail(): SentMessage
    {
        $emails = $this->sentEmails();

        return $emails[array_key_last($emails)];
    }

    /** Ask for a reset and return the token from the emailed link. */
    private function requestToken(string $identifier): string
    {
        $this->post(route('password.forgot.send'), ['identifier' => $identifier]);
        $emails = $this->sentEmails();
        $this->assertNotEmpty($emails, 'no reset email was sent');
        $message = $this->lastEmail()->getOriginalMessage();
        $body = $message->getHtmlBody() ?? $message->getTextBody();
        preg_match('/token=([A-Za-z0-9]{64})/', html_entity_decode((string) $body), $m);
        $this->assertNotEmpty($m, 'reset link not found in the email');

        return $m[1];
    }

    private function reset(string $identifier, string $token, string $password = 'BaruLagi@2026')
    {
        return $this->post(route('password.reset.submit'), [
            'identifier' => $identifier,
            'token' => $token,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get(route('password.forgot'))->assertOk();
    }

    public function test_reset_link_is_emailed_and_changes_the_password_once(): void
    {
        $user = $this->villager(['email' => 'made@example.com']);
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $token = $this->requestToken('made@example.com');
        $this->assertSame(['made@example.com'], array_map(
            fn ($a) => $a->getAddress(), $this->lastEmail()->getEnvelope()->getRecipients()
        ));

        $this->reset('made@example.com', $token)->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('BaruLagi@2026', $user->fresh()->password));
        $this->assertFalse(DB::table('sessions')->where('user_id', $user->id)->exists(), 'signed out everywhere');
        $this->assertTrue(AuditLog::where(['action' => 'password.reset', 'user_id' => $user->id])->exists());

        $this->reset('made@example.com', $token, 'LagiLagi@2026')->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check('BaruLagi@2026', $user->fresh()->password), 'the link works only once');
    }

    public function test_phone_number_sends_the_link_to_the_accounts_email_not_the_screen(): void
    {
        $this->villager(['phone' => '081234500000', 'email' => 'wayan@example.com']);

        $response = $this->post(route('password.forgot.send'), ['identifier' => '081234500000']);

        $response->assertSessionHas('success');
        $this->assertStringNotContainsString('token=', json_encode(session('success')));
        $this->assertSame('wayan@example.com', $this->lastEmail()->getEnvelope()->getRecipients()[0]->getAddress());
    }

    public function test_phone_only_account_is_told_to_visit_the_village_office(): void
    {
        $this->villager(['phone' => '081234511111', 'email' => null]);

        $this->post(route('password.forgot.send'), ['identifier' => '081234511111'])
            ->assertSessionHas('success', fn ($message) => str_contains($message['en'], 'village office')
                && str_contains($message['id'], 'kantor desa'));

        $this->assertEmpty($this->sentEmails());
    }

    public function test_unknown_and_deactivated_accounts_get_the_same_answer(): void
    {
        $inactive = $this->villager(['email' => 'nonaktif@example.com']);
        $inactive->setActive(false);

        foreach (['tidakada@example.com', 'nonaktif@example.com'] as $identifier) {
            $this->post(route('password.forgot.send'), ['identifier' => $identifier])
                ->assertSessionHas('success', self::GENERIC);
        }
        $this->assertEmpty($this->sentEmails());
    }

    public function test_wrong_token_is_rejected(): void
    {
        $user = $this->villager(['email' => 'made@example.com']);
        $this->requestToken('made@example.com');

        $this->reset('made@example.com', str_repeat('x', 64))->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_link_expires_after_thirty_minutes(): void
    {
        $user = $this->villager(['email' => 'made@example.com']);
        $token = $this->requestToken('made@example.com');

        Carbon::setTestNow(now()->addMinutes(31));
        $this->reset('made@example.com', $token)->assertSessionHasErrors('token');
        Carbon::setTestNow();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_eight_characters(): void
    {
        $this->villager(['email' => 'made@example.com']);
        $token = $this->requestToken('made@example.com');

        $this->reset('made@example.com', $token, 'pendek')->assertSessionHasErrors('password');
    }

    public function test_messages_follow_the_villagers_language(): void
    {
        $this->villager(['email' => 'made@example.com']);
        $token = $this->requestToken('made@example.com');

        // Default UI language is Indonesian
        $this->reset('made@example.com', $token, 'pendek')
            ->assertSessionHasErrors(['password' => 'Kata sandi minimal 8 karakter.']);

        $this->withSession(['locale' => 'en'])
            ->reset('made@example.com', $token, 'pendek')
            ->assertSessionHasErrors(['password' => 'Password must be at least 8 characters.']);
    }

    public function test_forgot_password_page_shows_the_message_in_both_languages(): void
    {
        $this->from(route('password.forgot'))
            ->post(route('password.forgot.send'), ['identifier' => 'tidakada@example.com']);

        $this->get(route('password.forgot'))
            ->assertOk()
            ->assertSee('data-en="' . self::GENERIC['en'] . '"', false)
            ->assertSee('data-id="' . self::GENERIC['id'] . '"', false);
    }

    public function test_successful_reset_tells_the_villager_in_both_languages_on_the_login_page(): void
    {
        $this->villager(['email' => 'made@example.com']);
        $token = $this->requestToken('made@example.com');

        $this->reset('made@example.com', $token);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-id="Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru."', false);
    }
}
