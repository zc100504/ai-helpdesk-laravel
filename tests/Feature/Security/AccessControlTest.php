<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Role-based access across the whole app (RoleMiddleware) and the security
 * headers every response carries.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    public static function adminOnlyPages(): array
    {
        return [
            'Laporan Masuk' => ['admin.tickets.index'],
            'Dasbor' => ['admin.dashboard'],
            'Kelola Staf' => ['admin.staff.index'],
            'Kelola Warga' => ['admin.users.index'],
            'Log Aktivitas' => ['admin.audit.index'],
            'Walk-in' => ['admin.tickets.create-walkin'],
            'CSV export' => ['admin.tickets.export'],
        ];
    }

    #[DataProvider('adminOnlyPages')]
    public function test_admin_pages_are_closed_to_everyone_else(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('admin.login'));
        $this->actingAs($this->villager())->get(route($route))->assertRedirect(route('chat.index'));
        $this->actingAs($this->pic())->get(route($route))->assertRedirect(route('pic.tickets.index'));
        $this->actingAs($this->kepalaDesa())->get(route($route))->assertRedirect(route('pic.tickets.index'));
    }

    public function test_admin_actions_are_refused_for_non_admins(): void
    {
        $ticket = $this->ticket();

        foreach ([$this->villager(), $this->pic()] as $user) {
            $this->actingAs($user)->post(route('admin.tickets.approve', $ticket))->assertRedirect();
            $this->actingAs($user)->post(route('admin.staff.store'), ['name' => 'Penyusup'])->assertRedirect();
        }

        $this->assertSame('pending', $ticket->fresh()->mlPrediction->status);
        $this->assertDatabaseMissing('users', ['name' => 'Penyusup']);
    }

    public function test_pic_pages_are_closed_to_villagers_and_guests(): void
    {
        $this->get(route('pic.tickets.index'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->villager())->get(route('pic.tickets.index'))->assertRedirect(route('chat.index'));
        $this->actingAs($this->admin())->get(route('pic.tickets.index'))->assertRedirect(route('admin.tickets.index'));
    }

    public function test_villager_pages_are_closed_to_staff(): void
    {
        $this->actingAs($this->admin())->get(route('my.reports'))->assertRedirect(route('admin.tickets.index'));
        $this->actingAs($this->pic())->get(route('my.reports'))->assertRedirect(route('pic.tickets.index'));
    }

    public function test_each_role_reaches_its_own_home_page(): void
    {
        $this->actingAs($this->admin())->get(route('admin.tickets.index'))->assertOk();
        $this->actingAs($this->pic())->get(route('pic.tickets.index'))->assertOk();
        $this->actingAs($this->kepalaDesa())->get(route('pic.tickets.index'))->assertOk();
        $this->actingAs($this->villager())->get(route('my.reports'))->assertOk();
    }

    public function test_notifications_page_works_for_every_role(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        foreach ([$this->admin(), $this->pic(), $this->villager()] as $user) {
            $this->actingAs($user)->get(route('notifications.index'))->assertOk();
        }
    }

    public static function publicPages(): array
    {
        return [['home'], ['chat.index'], ['login'], ['register'], ['admin.login'], ['password.forgot']];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_send_the_security_headers(string $route): void
    {
        $response = $this->get(route($route))->assertOk();

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_language_switch_accepts_only_en_and_id(): void
    {
        $this->postJson('/language/en')->assertOk()->assertJson(['locale' => 'en']);
        $this->assertSame('en', session('locale'));

        $this->postJson('/language/fr')->assertNotFound();
    }
}
