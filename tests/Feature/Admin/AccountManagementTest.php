<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Kelola Staf (/admin/staff) and Kelola Warga (/admin/users): creating and
 * editing accounts, the Kepala Desa rules, password resets and
 * deactivation instead of deletion.
 */
class AccountManagementTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    private function staffForm(array $data = []): array
    {
        return [
            'name' => 'Ketut Wirawan',
            'phone' => '081299887766',
            'email' => 'ketut@desapunggul.id',
            'department' => 'Kasi Pelayanan',
            'role' => 'pic',
            'password' => 'Rahasia@2026',
            'password_confirmation' => 'Rahasia@2026',
            ...$data,
        ];
    }

    private function sessionFor(User $user): void
    {
        DB::table('sessions')->insert([
            'id' => 'session-' . $user->id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);
    }

    // ── Staff ────────────────────────────────

    public function test_pages_render(): void
    {
        $admin = $this->admin();
        $pic = $this->pic();
        $villager = $this->villager();

        $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk()->assertSee($pic->name);
        $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.staff.edit', $pic))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($villager->name);
        $this->actingAs($admin)->get(route('admin.users.edit', $villager))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk();
    }

    public function test_admin_creates_a_pic_account(): void
    {
        $this->actingAs($this->admin())->post(route('admin.staff.store'), $this->staffForm())
            ->assertRedirect(route('admin.staff.index'));

        $user = User::where('email', 'ketut@desapunggul.id')->sole();
        $this->assertSame('pic', $user->role);
        $this->assertSame('Kasi Pelayanan', $user->department);
        $this->assertTrue(Hash::check('Rahasia@2026', $user->password));
        $this->assertTrue(AuditLog::where(['action' => 'staff.created', 'target_id' => $user->id])->exists());
    }

    public function test_staff_cannot_be_created_as_admin_or_villager(): void
    {
        foreach (['admin', 'villager'] as $role) {
            $this->actingAs($this->admin())->post(route('admin.staff.store'), $this->staffForm(['role' => $role]))
                ->assertSessionHasErrors('role');
        }
        $this->assertFalse(User::where('email', 'ketut@desapunggul.id')->exists());
    }

    public function test_staff_email_is_required(): void
    {
        $this->actingAs($this->admin())->post(route('admin.staff.store'), $this->staffForm(['email' => '']))
            ->assertSessionHasErrors('email');
    }

    public function test_kepala_desa_role_and_department_must_match(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.staff.store'), $this->staffForm(['role' => 'kepala_desa']))
            ->assertSessionHasErrors('department');
        $this->actingAs($admin)->post(route('admin.staff.store'), $this->staffForm(['department' => 'Kepala Desa']))
            ->assertSessionHasErrors('department');
    }

    public function test_the_last_active_kepala_desa_cannot_be_deactivated_or_demoted(): void
    {
        $admin = $this->admin();
        $kepala = $this->kepalaDesa();

        $this->actingAs($admin)->post(route('admin.staff.deactivate', $kepala))->assertSessionHas('error');
        $this->assertTrue($kepala->fresh()->isActive());

        $this->actingAs($admin)->put(route('admin.staff.update', $kepala), $this->staffForm([
            'name' => $kepala->name, 'email' => $kepala->email, 'phone' => '081200000001',
            'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasErrors('role');
        $this->assertSame('kepala_desa', $kepala->fresh()->role);
    }

    public function test_a_kepala_desa_can_be_deactivated_when_another_is_active(): void
    {
        $kepala = $this->kepalaDesa();
        $this->kepalaDesa();

        $this->actingAs($this->admin())->post(route('admin.staff.deactivate', $kepala))->assertSessionHas('success');

        $this->assertFalse($kepala->fresh()->isActive());
    }

    public function test_deactivating_staff_signs_them_out_and_reactivating_restores_them(): void
    {
        $admin = $this->admin();
        $pic = $this->pic();
        $this->sessionFor($pic);

        $this->actingAs($admin)->post(route('admin.staff.deactivate', $pic))->assertSessionHas('success');
        $this->assertFalse($pic->fresh()->isActive());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $pic->id)->count());
        $this->assertTrue(User::whereKey($pic->id)->exists(), 'accounts are never deleted');

        $this->actingAs($admin)->post(route('admin.staff.reactivate', $pic))->assertSessionHas('success');
        $this->assertTrue($pic->fresh()->isActive());
        $this->assertSame(2, AuditLog::whereIn('action', ['staff.deactivated', 'staff.reactivated'])->count());
    }

    public function test_changing_a_staff_password_signs_them_out_and_logs_no_password(): void
    {
        $pic = $this->pic('Kasi Pelayanan', ['phone' => '081200000002']);
        $this->sessionFor($pic);

        $this->actingAs($this->admin())->put(route('admin.staff.update', $pic), $this->staffForm([
            'name' => $pic->name, 'email' => $pic->email, 'phone' => '081200000002',
            'password' => 'BaruSekali@1', 'password_confirmation' => 'BaruSekali@1',
        ]))->assertRedirect(route('admin.staff.index'));

        $this->assertTrue(Hash::check('BaruSekali@1', $pic->fresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $pic->id)->count());
        $log = AuditLog::where('action', 'staff.updated')->sole();
        $this->assertTrue($log->new_values['password_changed']);
        $this->assertStringNotContainsString('BaruSekali', json_encode([$log->old_values, $log->new_values]));
    }

    public function test_staff_tools_cannot_touch_admin_or_villager_accounts(): void
    {
        $admin = $this->admin();

        foreach ([$this->admin(), $this->villager()] as $target) {
            $this->actingAs($admin)->get(route('admin.staff.edit', $target))->assertForbidden();
            $this->actingAs($admin)->post(route('admin.staff.deactivate', $target))->assertForbidden();
            $this->assertTrue($target->fresh()->isActive());
        }
    }

    // ── Villagers ────────────────────────────

    public function test_admin_updates_a_villagers_details(): void
    {
        $villager = $this->villager(['name' => 'Nama Lama']);

        $this->actingAs($this->admin())->put(route('admin.users.update', $villager), [
            'name' => 'Nama Baru', 'phone' => '081377788899', 'email' => '',
        ])->assertRedirect(route('admin.users.edit', $villager));

        $villager->refresh();
        $this->assertSame('Nama Baru', $villager->name);
        $this->assertSame('081377788899', $villager->phone);
        $this->assertNull($villager->email);
        $log = AuditLog::where('action', 'user.updated')->sole();
        $this->assertSame('Nama Lama', $log->old_values['name']);
    }

    public function test_villager_needs_a_phone_or_an_email(): void
    {
        $villager = $this->villager();

        $this->actingAs($this->admin())->put(route('admin.users.update', $villager), [
            'name' => 'Tanpa Kontak', 'phone' => '', 'email' => '',
        ])->assertSessionHasErrors('phone');
    }

    public function test_villager_phone_must_be_unique(): void
    {
        $taken = $this->villager(['phone' => '081311112222']);
        $villager = $this->villager();

        $this->actingAs($this->admin())->put(route('admin.users.update', $villager), [
            'name' => $villager->name, 'phone' => $taken->phone,
        ])->assertSessionHasErrors('phone');
    }

    public function test_villager_tools_redirect_or_refuse_staff_accounts(): void
    {
        $admin = $this->admin();
        $pic = $this->pic();

        $this->actingAs($admin)->get(route('admin.users.edit', $pic))->assertRedirect(route('admin.staff.index'));
        $this->actingAs($admin)->put(route('admin.users.update', $pic), ['name' => 'X', 'phone' => '0812'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.deactivate', $pic))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.reset-password', $admin), [
            'password' => 'Takeover@1', 'password_confirmation' => 'Takeover@1',
        ])->assertForbidden();
    }

    public function test_villager_password_reset_by_admin_ends_their_sessions(): void
    {
        $villager = $this->villager();
        $this->sessionFor($villager);

        $this->actingAs($this->admin())->post(route('admin.users.reset-password', $villager), [
            'password' => 'Warga@2026', 'password_confirmation' => 'Warga@2026',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('Warga@2026', $villager->fresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $villager->id)->count());
        $this->assertTrue(AuditLog::where('action', 'user.password_reset')->exists());
    }

    public function test_deactivated_villager_keeps_their_tickets(): void
    {
        $villager = $this->villager();
        $ticket = $this->ticket(['user_id' => $villager->id]);

        $this->actingAs($this->admin())->post(route('admin.users.deactivate', $villager))->assertSessionHas('success');

        $this->assertFalse($villager->fresh()->isActive());
        $this->assertSame($villager->id, $ticket->fresh()->user_id);
    }

    public function test_deactivated_villager_still_signed_in_is_logged_out_on_the_next_request(): void
    {
        $villager = $this->villager();
        $villager->setActive(false);

        $this->actingAs($villager)->get(route('my.reports'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
