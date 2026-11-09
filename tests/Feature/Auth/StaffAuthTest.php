<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Admin\AuthController: staff portal /admin/login, /admin/logout. */
class StaffAuthTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'staf@desapunggul.id';
    private const PHONE = '081234567890';
    private const PASSWORD = 'Staff@2026';

    private function user(string $role, ?string $department = null): User
    {
        return User::factory()->create([
            'role' => $role,
            'department' => $department,
            'email' => self::EMAIL,
            'phone' => self::PHONE,
            'password' => self::PASSWORD,
        ]);
    }

    private function login(string $email = self::EMAIL, string $password = self::PASSWORD, array $extra = [])
    {
        return $this->from('/admin/login')->post('/admin/login', [
            'email' => $email,
            'password' => $password,
            ...$extra,
        ]);
    }

    public function test_login_page_renders(): void
    {
        $this->get('/admin/login')->assertOk()->assertViewIs('admin.auth.login');
    }

    #[DataProvider('landingPages')]
    public function test_each_staff_role_lands_on_its_own_dashboard(string $role, ?string $department, string $routeName): void
    {
        $user = $this->user($role, $department);

        $this->login()->assertRedirect(route($routeName));

        $this->assertAuthenticatedAs($user);
    }

    public static function landingPages(): array
    {
        return [
            'admin' => ['admin', null, 'admin.tickets.index'],
            'pic' => ['pic', 'Kasi Pelayanan', 'pic.tickets.index'],
            'kepala desa' => ['kepala_desa', 'Kepala Desa', 'pic.tickets.index'],
        ];
    }

    public function test_login_returns_to_the_page_that_required_it(): void
    {
        $this->user('admin');

        $this->withSession(['url.intended' => url('/admin/audit-logs')]);

        $this->login()->assertRedirect(url('/admin/audit-logs'));
    }

    public function test_villagers_cannot_use_the_staff_portal(): void
    {
        $this->user('villager');

        $this->login()
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email' => 'Akun ini bukan akun staf. Silakan masuk melalui halaman Masuk warga.']);

        $this->assertGuest();
    }

    public function test_staff_cannot_sign_in_with_a_phone_number(): void
    {
        $this->user('admin');

        $this->login(self::PHONE)
            ->assertSessionHasErrors(['email' => 'Masuk menggunakan email staf, bukan nomor HP.']);

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_never_flashed_back(): void
    {
        $this->user('admin');

        $this->login(password: 'salah-sekali')
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.'])
            ->assertSessionHasInput('email', self::EMAIL);

        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();
    }

    public function test_unknown_email_gets_the_same_error_as_a_wrong_password(): void
    {
        $this->login('tidak.ada@desapunggul.id')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_a_wrong_password_on_a_villager_account_does_not_reveal_its_role(): void
    {
        $this->user('villager');

        $this->login(password: 'salah-sekali')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_email_and_password_are_required(): void
    {
        $this->from('/admin/login')->post('/admin/login', [])
            ->assertSessionHasErrors(['email' => 'Masukkan email staf Anda.'])
            ->assertSessionHasErrors('password');
    }

    public function test_deactivated_staff_cannot_log_in(): void
    {
        $this->user('pic', 'Kasi Pelayanan')->setActive(false);

        $this->login()
            ->assertSessionHasErrors(['email' => 'Akun ini telah dinonaktifkan. Hubungi admin desa.']);

        $this->assertGuest();
    }

    public function test_remember_me_sets_the_remember_cookie(): void
    {
        $this->user('admin');

        $this->login(extra: ['remember' => '1'])->assertCookie(Auth::guard()->getRecallerName());
    }

    public function test_no_remember_cookie_unless_asked_for(): void
    {
        $this->user('admin');

        $this->login()->assertCookieMissing(Auth::guard()->getRecallerName());
    }

    public function test_login_rotates_the_session_id_and_csrf_token_to_stop_session_fixation(): void
    {
        $this->user('admin');
        $fixedId = str_repeat('a', 40);
        $this->withCookie(config('session.cookie'), $fixedId);
        $this->withSession(['_token' => 'token-before-login']);

        // Control: a failed attempt keeps both, so the checks below can tell the difference
        $this->login(password: 'salah-sekali');
        $this->assertSame($fixedId, session()->getId());
        $this->assertSame('token-before-login', session()->token());

        $this->login();

        $this->assertAuthenticated();
        $this->assertNotSame($fixedId, session()->getId());
        $this->assertNotSame('token-before-login', session()->token());
    }

    public function test_login_is_limited_to_five_attempts_a_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->login(password: 'salah-sekali')->assertRedirect('/admin/login');
        }

        $this->login(password: 'salah-sekali')->assertTooManyRequests();
    }

    public function test_guests_on_staff_pages_are_sent_to_the_staff_portal(): void
    {
        $this->get('/admin/tickets')->assertRedirect(route('admin.login'));
        $this->get('/pic/tickets')->assertRedirect(route('admin.login'));
    }

    public function test_logout_returns_to_the_staff_portal(): void
    {
        $this->actingAs($this->user('admin'))
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_logout_needs_a_signed_in_user(): void
    {
        $this->post('/admin/logout')->assertRedirect();

        $this->assertGuest();
    }
}
