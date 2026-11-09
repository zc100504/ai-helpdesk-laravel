<?php

namespace Tests\Feature\Account;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Villager's own account: Profil (/profile) and Pengaturan (/settings,
 * password change).
 */
class VillagerAccountTest extends TestCase
{
    use RefreshDatabase;
    use HelpdeskFactory;

    public function test_profile_and_settings_pages_render(): void
    {
        $villager = $this->villager();

        $this->actingAs($villager)->get(route('profile.edit'))->assertOk()->assertSee($villager->name);
        $this->actingAs($villager)->get(route('settings.edit'))->assertOk();
    }

    public function test_staff_are_sent_away_from_villager_account_pages(): void
    {
        $this->actingAs($this->admin())->get(route('profile.edit'))->assertRedirect(route('admin.tickets.index'));
    }

    public function test_name_can_change_without_the_password(): void
    {
        $villager = $this->villager(['name' => 'Nama Lama']);

        $this->actingAs($villager)->put(route('profile.update'), [
            'name' => 'Nama Baru', 'phone' => $villager->phone, 'email' => $villager->email,
        ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $villager->fresh()->name);
        $this->assertTrue(AuditLog::where('action', 'profile.updated')->exists());
    }

    public function test_changing_phone_needs_the_current_password(): void
    {
        $villager = $this->villager();
        $old = $villager->phone;

        $this->actingAs($villager)->put(route('profile.update'), [
            'name' => $villager->name, 'phone' => '081355566677', 'email' => $villager->email,
        ])->assertSessionHasErrors('current_password');
        $this->assertSame($old, $villager->fresh()->phone);

        $this->actingAs($villager)->put(route('profile.update'), [
            'name' => $villager->name, 'phone' => '081355566677', 'email' => $villager->email,
            'current_password' => 'salah-sekali',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame($old, $villager->fresh()->phone);

        $this->actingAs($villager)->put(route('profile.update'), [
            'name' => $villager->name, 'phone' => '081355566677', 'email' => $villager->email,
            'current_password' => 'password',
        ])->assertSessionHasNoErrors();
        $this->assertSame('081355566677', $villager->fresh()->phone);
    }

    public function test_changing_phone_keeps_the_villagers_tickets(): void
    {
        $villager = $this->villager();
        $ticket = $this->ticket(['user_id' => $villager->id, 'user_phone' => $villager->phone]);

        $this->actingAs($villager)->put(route('profile.update'), [
            'name' => $villager->name, 'phone' => '081355566677', 'email' => $villager->email,
            'current_password' => 'password',
        ]);

        $this->assertSame($villager->id, $ticket->fresh()->user_id);
    }

    public function test_phone_must_be_10_to_15_digits(): void
    {
        $villager = $this->villager();

        foreach (['0812345', '0812345678901234', '0812-3456-789'] as $bad) {
            $this->actingAs($villager)->put(route('profile.update'), [
                'name' => $villager->name, 'phone' => $bad, 'email' => $villager->email, 'current_password' => 'password',
            ])->assertSessionHasErrors('phone');
        }
    }

    public function test_password_change_signs_out_other_devices(): void
    {
        $villager = $this->villager();
        DB::table('sessions')->insert(['id' => 'other-phone', 'user_id' => $villager->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($villager)->put(route('settings.password'), [
            'current_password' => 'password',
            'password' => 'KataSandiBaru1',
            'password_confirmation' => 'KataSandiBaru1',
        ])->assertRedirect(route('settings.edit'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('KataSandiBaru1', $villager->fresh()->password));
        $this->assertFalse(DB::table('sessions')->where('id', 'other-phone')->exists());
        $this->assertTrue(AuditLog::where('action', 'password.changed')->exists());
    }

    public function test_password_change_rules(): void
    {
        $villager = $this->villager();
        $change = fn (array $data) => $this->actingAs($villager)->put(route('settings.password'), $data);

        $change(['current_password' => 'salah', 'password' => 'KataSandiBaru1', 'password_confirmation' => 'KataSandiBaru1'])
            ->assertSessionHasErrors('current_password');
        $change(['current_password' => 'password', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $change(['current_password' => 'password', 'password' => 'KataSandiBaru1', 'password_confirmation' => 'LainLagi123'])
            ->assertSessionHasErrors('password');
        $change(['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $villager->fresh()->password));
    }
}
