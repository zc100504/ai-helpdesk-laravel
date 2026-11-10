<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Cloudflare Turnstile bot check on register, villager login, staff login
 * and forgot password. Off unless both keys are set; when on, the widget's
 * token (cf-turnstile-response) is verified with Cloudflare's siteverify.
 * Cloudflare is always faked here.
 */
class TurnstileTest extends TestCase
{
    use HelpdeskFactory, RefreshDatabase;

    private const VERIFY = 'challenges.cloudflare.com/turnstile/v0/siteverify';
    private const BOT_ID = 'Selesaikan dulu pemeriksaan keamanan (bukan robot), lalu coba lagi.';
    private const BOT_EN = 'Please complete the security check (are you human?) and try again.';

    private function enable(bool $cloudflareSaysHuman = true): void
    {
        // Cloudflare's published test keys
        config([
            'services.turnstile.site_key'   => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
        ]);
        Http::fake([self::VERIFY => Http::response([
            'success' => $cloudflareSaysHuman,
            'error-codes' => $cloudflareSaysHuman ? [] : ['invalid-input-response'],
        ])]);
    }

    private function registration(array $extra = []): array
    {
        return [
            'name' => 'Made Wirawan', 'phone' => '081299990001', 'email' => 'made@example.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', ...$extra,
        ];
    }

    // ── Off by default ─────────────────────────────────────────────────────

    public function test_without_keys_there_is_no_widget_and_forms_work_as_before(): void
    {
        foreach (['login', 'register', 'password.forgot', 'admin.login'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee('cf-turnstile', false);
        }

        $this->post(route('register'), $this->registration())->assertRedirect(route('chat.index'));
        Http::assertNothingSent();
    }

    // ── Widget ─────────────────────────────────────────────────────────────

    public function test_with_keys_every_sign_in_form_shows_the_widget(): void
    {
        $this->enable();

        foreach (['login', 'register', 'password.forgot', 'admin.login'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('class="cf-turnstile"', false)
                ->assertSee('data-sitekey="1x00000000000000000000AA"', false)
                ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false)
                ->assertDontSee('1x0000000000000000000000000000000AA');   // the secret never reaches the page
        }
        $this->get(route('admin.login'))->assertSee('data-language="id"', false);
    }

    public function test_the_csp_allows_only_the_turnstile_script_and_frame_from_outside(): void
    {
        $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com;", $csp);
        $this->assertStringContainsString('frame-src https://challenges.cloudflare.com;', $csp);
    }

    // ── Register ───────────────────────────────────────────────────────────

    public function test_register_without_the_check_is_refused(): void
    {
        $this->enable();

        $this->from(route('register'))->post(route('register'), $this->registration())
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['cf-turnstile-response' => self::BOT_ID]);

        $this->assertSame(0, User::count());
        Http::assertNothingSent();                         // no token → no call to Cloudflare
    }

    public function test_register_with_a_token_cloudflare_rejects_is_refused(): void
    {
        $this->enable(cloudflareSaysHuman: false);

        $this->post(route('register'), $this->registration(['cf-turnstile-response' => 'bot-token']))
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertSame(0, User::count());
    }

    public function test_register_with_a_valid_token_creates_the_account_and_sends_the_secret_and_visitor_ip(): void
    {
        $this->enable();

        $this->post(route('register'), $this->registration(['cf-turnstile-response' => 'human-token']))
            ->assertRedirect(route('chat.index'));

        $this->assertSame(1, User::where('phone', '081299990001')->count());
        Http::assertSent(fn ($request) => str_contains($request->url(), self::VERIFY)
            && $request['secret'] === '1x0000000000000000000000000000000AA'
            && $request['response'] === 'human-token'
            && $request['remoteip'] === '127.0.0.1');
    }

    public function test_the_message_follows_the_villagers_language(): void
    {
        $this->enable();

        $this->withSession(['locale' => 'en'])->post(route('register'), $this->registration())
            ->assertSessionHasErrors(['cf-turnstile-response' => self::BOT_EN]);
    }

    // ── Villager login ─────────────────────────────────────────────────────

    public function test_villager_login_needs_the_check(): void
    {
        $this->enable();
        $villager = $this->villager();

        $this->post(route('login'), ['credential' => $villager->phone, 'password' => 'password'])
            ->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();

        $this->post(route('login'), ['credential' => $villager->phone, 'password' => 'password',
                                     'cf-turnstile-response' => 'human-token'])
            ->assertRedirect(route('chat.index'));
        $this->assertAuthenticatedAs($villager);
    }

    // ── Staff login ────────────────────────────────────────────────────────

    public function test_staff_login_needs_the_check_and_still_signs_in_with_it(): void
    {
        $this->enable();
        $admin = $this->admin(['email' => 'admin@desapunggul.test']);

        $this->post(route('admin.login.attempt'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors(['cf-turnstile-response' => self::BOT_ID]);
        $this->assertGuest();

        // The token is not part of the credentials (it used to be validate()'s whole array)
        $this->post(route('admin.login.attempt'), ['email' => $admin->email, 'password' => 'password',
                                                   'cf-turnstile-response' => 'human-token'])
            ->assertRedirect(route('admin.tickets.index'));
        $this->assertAuthenticatedAs($admin);
    }

    // ── Forgot password ────────────────────────────────────────────────────

    public function test_forgot_password_needs_the_check(): void
    {
        $this->enable();

        $this->post(route('password.forgot.send'), ['identifier' => 'someone@example.test'])
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->post(route('password.forgot.send'), ['identifier' => 'someone@example.test',
                                                    'cf-turnstile-response' => 'human-token'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }

    // ── Cloudflare's check unreachable ─────────────────────────────────────

    public function test_if_cloudflares_check_is_unreachable_people_can_still_sign_in(): void
    {
        config([
            'services.turnstile.site_key'   => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
        ]);
        Http::fake([self::VERIFY => Http::failedConnection()]);
        $villager = $this->villager();

        $this->post(route('login'), ['credential' => $villager->phone, 'password' => 'password',
                                     'cf-turnstile-response' => 'human-token'])
            ->assertRedirect(route('chat.index'));
        $this->assertAuthenticatedAs($villager);
    }
}
