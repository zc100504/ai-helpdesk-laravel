<?php

namespace Tests\Feature\Auth;

use App\Models\Conversation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Auth\AuthController: villager /login, /register, /logout. */
class VillagerAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '081234567890';
    private const EMAIL = 'wayan@example.com';
    private const PASSWORD = 'Rahasia@2026';

    private function villager(array $attributes = []): User
    {
        return User::factory()->create([
            'role' => 'villager',
            'phone' => self::PHONE,
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
            ...$attributes,
        ]);
    }

    private function login(string $credential, string $password = self::PASSWORD, array $extra = [])
    {
        return $this->from('/login')->post('/login', [
            'credential' => $credential,
            'password' => $password,
            ...$extra,
        ]);
    }

    private function registration(array $overrides = []): array
    {
        return [
            'name' => 'Wayan Sudana',
            'phone' => self::PHONE,
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            ...$overrides,
        ];
    }

    // ── Login ───────────────────────────────────────────────────────────

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login');
    }

    public function test_villager_can_log_in_with_phone(): void
    {
        $villager = $this->villager();

        $this->login(self::PHONE)->assertRedirect(route('chat.index'));

        $this->assertAuthenticatedAs($villager);
    }

    public function test_villager_can_log_in_with_email(): void
    {
        $villager = $this->villager();

        $this->login(self::EMAIL)->assertRedirect(route('chat.index'));

        $this->assertAuthenticatedAs($villager);
    }

    public function test_login_returns_to_the_page_that_required_it(): void
    {
        $this->villager();

        $this->withSession(['url.intended' => url('/ticket/create?chat=5')]);

        $this->login(self::PHONE)->assertRedirect(url('/ticket/create?chat=5'));
    }

    public function test_wrong_password_is_rejected_and_never_flashed_back(): void
    {
        $this->villager();

        $this->login(self::PHONE, 'salah-sekali')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['credential' => 'Incorrect credentials.'])
            ->assertSessionHasInput('credential', self::PHONE);

        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();
    }

    public function test_unknown_account_gets_the_same_error_as_a_wrong_password(): void
    {
        $this->login('089999999999')
            ->assertSessionHasErrors(['credential' => 'Incorrect credentials.']);

        $this->assertGuest();
    }

    #[DataProvider('missingFields')]
    public function test_credential_and_password_are_required(array $payload, string $field): void
    {
        $this->from('/login')->post('/login', $payload)->assertSessionHasErrors($field);

        $this->assertGuest();
    }

    public static function missingFields(): array
    {
        return [
            'no credential' => [['password' => 'x'], 'credential'],
            'no password' => [['credential' => self::PHONE], 'password'],
        ];
    }

    #[DataProvider('staffAccounts')]
    public function test_staff_accounts_cannot_use_the_villager_form(string $role, ?string $department): void
    {
        $this->villager(['role' => $role, 'department' => $department]);

        $this->login(self::EMAIL)
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['credential' => 'Ini akun staf. Silakan masuk melalui portal admin.']);

        $this->assertGuest();
    }

    public static function staffAccounts(): array
    {
        return [
            'admin' => ['admin', null],
            'pic' => ['pic', 'Kasi Pelayanan'],
            'kepala desa' => ['kepala_desa', 'Kepala Desa'],
        ];
    }

    public function test_staff_error_follows_the_session_language(): void
    {
        $this->villager(['role' => 'admin']);

        $this->withSession(['locale' => 'en'])
            ->login(self::EMAIL)
            ->assertSessionHasErrors(['credential' => 'This is a staff account. Please sign in through the admin portal.']);
    }

    public function test_a_wrong_password_on_a_staff_account_does_not_reveal_it_is_staff(): void
    {
        $this->villager(['role' => 'admin']);

        $this->login(self::EMAIL, 'salah-sekali')
            ->assertSessionHasErrors(['credential' => 'Incorrect credentials.']);
    }

    public function test_deactivated_villager_cannot_log_in(): void
    {
        $this->villager()->setActive(false);

        $this->login(self::PHONE)
            ->assertSessionHasErrors(['credential' => 'Akun ini telah dinonaktifkan. Silakan hubungi kantor desa.']);

        $this->assertGuest();
    }

    public function test_remember_me_sets_the_remember_cookie(): void
    {
        $this->villager();

        $this->login(self::PHONE, extra: ['remember' => '1'])
            ->assertCookie(Auth::guard()->getRecallerName());
    }

    public function test_no_remember_cookie_unless_asked_for(): void
    {
        $this->villager();

        $this->login(self::PHONE)->assertCookieMissing(Auth::guard()->getRecallerName());
    }

    public function test_login_rotates_the_session_id_and_csrf_token_to_stop_session_fixation(): void
    {
        $this->villager();
        $fixedId = str_repeat('a', 40);
        $this->withCookie(config('session.cookie'), $fixedId);
        $this->withSession(['_token' => 'token-before-login']);

        // Control: a failed attempt keeps both, so the checks below can tell the difference
        $this->login(self::PHONE, 'salah-sekali');
        $this->assertSame($fixedId, session()->getId());
        $this->assertSame('token-before-login', session()->token());

        $this->login(self::PHONE);

        $this->assertAuthenticated();
        $this->assertNotSame($fixedId, session()->getId());
        $this->assertNotSame('token-before-login', session()->token());
    }

    public function test_login_claims_this_browsers_guest_chats_only(): void
    {
        $villager = $this->villager();
        $mine = Conversation::create(['session_id' => 'chat-mine']);
        $other = Conversation::create(['session_id' => 'chat-other']);

        $this->withSession(['chat_session_id' => 'chat-mine'])->login(self::PHONE);

        $this->assertSame($villager->id, $mine->fresh()->user_id);
        $this->assertNull($other->fresh()->user_id);
    }

    public function test_login_is_limited_to_five_attempts_a_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->login(self::PHONE, 'salah-sekali')->assertRedirect('/login');
        }

        $this->login(self::PHONE, 'salah-sekali')->assertTooManyRequests();
    }

    public function test_registration_is_limited_to_five_attempts_a_minute(): void
    {
        // Failing sign-ups (password mismatch) keep the visitor a guest, so
        // each one reaches the limiter (O6: /register had no limit)
        $bad = $this->registration(['password_confirmation' => 'beda-sekali']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/register')->post('/register', $bad)->assertRedirect('/register');
        }

        $this->from('/register')->post('/register', $bad)->assertTooManyRequests();
        $this->assertDatabaseCount('users', 0);
    }

    // ── Logout ──────────────────────────────────────────────────────────

    public function test_logout_ends_the_session_and_returns_home(): void
    {
        $this->actingAs($this->villager())->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_logout_needs_a_signed_in_user(): void
    {
        $this->post('/logout')->assertRedirect();

        $this->assertGuest();
    }

    // ── Register ────────────────────────────────────────────────────────

    public function test_registering_creates_a_villager_and_signs_them_in(): void
    {
        $this->post('/register', $this->registration())->assertRedirect(route('chat.index'));

        $user = User::where('phone', self::PHONE)->firstOrFail();
        $this->assertSame('villager', $user->role);
        $this->assertSame(self::EMAIL, $user->email);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_optional(): void
    {
        $this->post('/register', $this->registration(['email' => '']))->assertRedirect(route('chat.index'));

        $this->assertNull(User::where('phone', self::PHONE)->firstOrFail()->email);
    }

    public function test_registration_cannot_choose_its_own_role(): void
    {
        $this->post('/register', $this->registration(['role' => 'admin', 'department' => 'Kepala Desa']));

        $user = User::where('phone', self::PHONE)->firstOrFail();
        $this->assertSame('villager', $user->role);
        $this->assertNull($user->department);
    }

    #[DataProvider('invalidRegistrations')]
    public function test_invalid_registrations_are_rejected(array $overrides, string $field): void
    {
        $this->from('/register')
            ->post('/register', $this->registration($overrides))
            ->assertRedirect('/register')
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public static function invalidRegistrations(): array
    {
        return [
            'no name' => [['name' => ''], 'name'],
            'phone too short' => [['phone' => '081234567'], 'phone'],
            'phone too long' => [['phone' => '0812345678901234'], 'phone'],
            'phone not digits' => [['phone' => '+6281234567890'], 'phone'],
            'bad email' => [['email' => 'bukan-email'], 'email'],
            'password too short' => [['password' => 'pendek1', 'password_confirmation' => 'pendek1'], 'password'],
            'password mismatch' => [['password_confirmation' => 'beda-sekali-123'], 'password'],
        ];
    }

    #[DataProvider('takenContacts')]
    public function test_phone_and_email_must_be_unique(array $overrides, string $field): void
    {
        $this->villager();

        $this->from('/register')
            ->post('/register', $this->registration(['phone' => '081111111111', 'email' => 'lain@example.com', ...$overrides]))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('users', 1);
    }

    public static function takenContacts(): array
    {
        return [
            'phone taken' => [['phone' => self::PHONE], 'phone'],
            'email taken' => [['email' => self::EMAIL], 'email'],
        ];
    }

    public function test_registering_claims_only_unlinked_tickets_with_that_phone(): void
    {
        $someoneElse = $this->villager(['phone' => '081111111111', 'email' => 'lain@example.com']);
        $walkIn = $this->ticket(['user_phone' => self::PHONE]);
        $otherPhone = $this->ticket(['user_phone' => '082222222222']);
        $alreadyOwned = $this->ticket(['user_phone' => self::PHONE, 'user_id' => $someoneElse->id]);

        $this->post('/register', $this->registration());

        $user = User::where('phone', self::PHONE)->firstOrFail();
        $this->assertSame($user->id, $walkIn->fresh()->user_id);
        $this->assertNull($otherPhone->fresh()->user_id);
        $this->assertSame($someoneElse->id, $alreadyOwned->fresh()->user_id);
    }

    private function ticket(array $attributes): Ticket
    {
        return Ticket::create([
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati.',
            ...$attributes,
        ]);
    }
}
