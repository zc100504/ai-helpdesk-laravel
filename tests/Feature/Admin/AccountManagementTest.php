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

    // UAT OBS-8 (2026-11-23): the Kepala Desa role sets its own department;
    // a PIC still can't be put in the Kepala Desa department
    public function test_kepala_desa_role_sets_the_department_and_pic_cannot_take_it(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.staff.store'), $this->staffForm(['department' => 'Kepala Desa']))
            ->assertSessionHasErrors('department');

        // Department sent wrong (or not at all — the form disables it) → Kepala Desa
        $this->actingAs($admin)->post(route('admin.staff.store'), $this->staffForm(['role' => 'kepala_desa']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Kepala Desa', User::where('email', 'ketut@desapunggul.id')->value('department'));

        $form = $this->staffForm(['role' => 'kepala_desa', 'email' => 'made@desapunggul.id', 'phone' => '081299887700', 'replace_kepala' => '1']);
        unset($form['department']);
        $this->actingAs($admin)->post(route('admin.staff.store'), $form)->assertSessionHasNoErrors();
        $this->assertSame('Kepala Desa', User::where('email', 'made@desapunggul.id')->value('department'));
    }

    public function test_the_staff_form_asks_for_the_role_first_and_offers_no_kepala_department_to_a_pic(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admin.staff.create'))->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'id="department"'), strpos($html, 'id="role"'));
        $this->assertStringNotContainsString('<option value="Kepala Desa"', $html);
        $this->assertStringContainsString('<option value="Kasi Kesejahteraan"', $html);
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

    // Old data can still hold two active Kepala Desa (the live site did, UAT
    // OBS-3) — deactivating one of them must stay possible
    public function test_a_kepala_desa_can_be_deactivated_when_another_is_active(): void
    {
        $kepala = $this->kepalaDesa();
        $this->kepalaDesa();

        $this->actingAs($this->admin())->post(route('admin.staff.deactivate', $kepala))->assertSessionHas('success');

        $this->assertFalse($kepala->fresh()->isActive());
    }

    // ── Only one active Kepala Desa (UAT OBS-3, 2026-11-22) ──

    private function kepalaForm(array $data = []): array
    {
        return $this->staffForm(['role' => 'kepala_desa', 'department' => 'Kepala Desa', ...$data]);
    }

    public function test_a_second_kepala_desa_is_refused_without_the_handover_box(): void
    {
        $current = $this->kepalaDesa();

        $this->actingAs($this->admin())->post(route('admin.staff.store'), $this->kepalaForm())
            ->assertSessionHasErrors(['role' => "Sudah ada Kepala Desa aktif ({$current->name}). Hanya boleh satu — centang \"Gantikan\" untuk menonaktifkan akun lama."]);

        $this->assertFalse(User::where('email', 'ketut@desapunggul.id')->exists());
        $this->assertTrue($current->fresh()->isActive());
    }

    public function test_handover_creates_the_new_kepala_desa_and_deactivates_the_old_one(): void
    {
        $current = $this->kepalaDesa();
        $this->sessionFor($current);

        $this->actingAs($this->admin())->post(route('admin.staff.store'), $this->kepalaForm(['replace_kepala' => '1']))
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, "{$current->name} (Kepala Desa sebelumnya) dinonaktifkan"));

        $new = User::where('email', 'ketut@desapunggul.id')->sole();
        $this->assertSame([$new->id], User::active()->where('role', 'kepala_desa')->pluck('id')->all());
        $this->assertFalse($current->fresh()->isActive());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $current->id)->count());
        $audit = AuditLog::where(['action' => 'staff.deactivated', 'target_id' => $current->id])->sole();
        $this->assertSame($new->name, $audit->new_values['replaced_by']);
    }

    public function test_promoting_a_pic_to_kepala_desa_needs_the_handover_too(): void
    {
        $admin = $this->admin();
        $current = $this->kepalaDesa();
        $pic = $this->pic('Sekretaris Desa');
        $promote = $this->kepalaForm(['name' => $pic->name, 'email' => $pic->email, 'phone' => '081200000002',
                                      'password' => '', 'password_confirmation' => '']);

        $this->actingAs($admin)->put(route('admin.staff.update', $pic), $promote)->assertSessionHasErrors('role');
        $this->assertSame('pic', $pic->fresh()->role);

        $this->actingAs($admin)->put(route('admin.staff.update', $pic), [...$promote, 'replace_kepala' => '1'])
            ->assertRedirect(route('admin.staff.index'));
        $this->assertSame('kepala_desa', $pic->fresh()->role);
        $this->assertFalse($current->fresh()->isActive());
    }

    public function test_the_current_kepala_desa_can_still_be_edited(): void
    {
        $kepala = $this->kepalaDesa();

        $this->actingAs($this->admin())->put(route('admin.staff.update', $kepala), $this->kepalaForm([
            'name' => 'Nama Baru', 'email' => $kepala->email, 'phone' => '081200000003',
            'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $kepala->fresh()->name);
        $this->assertTrue($kepala->fresh()->isActive());
    }

    public function test_an_old_kepala_desa_cannot_be_reactivated_beside_the_current_one(): void
    {
        $current = $this->kepalaDesa();
        $old = $this->kepalaDesa();
        $old->setActive(false);

        $this->actingAs($this->admin())->post(route('admin.staff.reactivate', $old))
            ->assertSessionHas('error', fn ($m) => str_contains($m, "Sudah ada Kepala Desa aktif ({$current->name})"));

        $this->assertFalse($old->fresh()->isActive());
    }

    public function test_the_handover_box_is_offered_only_when_a_kepala_desa_exists(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk()->assertDontSee('name="replace_kepala"', false);

        $current = $this->kepalaDesa();
        $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk()
            ->assertSee('name="replace_kepala"', false)->assertSee("Gantikan {$current->name}");
        $this->actingAs($admin)->get(route('admin.staff.edit', $current))->assertOk()->assertDontSee('name="replace_kepala"', false);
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
