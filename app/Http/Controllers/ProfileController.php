<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Villager's own profile (chat sidebar → account menu → Profil).
 * Mirrors Admin\AdminUserController::update — phone OR email, and a phone
 * change carries the villager's tickets (user_phone) over to the new number.
 */
class ProfileController extends Controller
{
    private const TRACKED = ['name', 'phone', 'email'];

    public function edit(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $t    = fn ($en, $id) => app()->getLocale() === 'en' ? $en : $id;

        // Phone/email are login identifiers and the phone decides which
        // tickets show in My Reports — changing either needs the password.
        $sensitive = (string) $request->input('phone') !== (string) $user->phone
                  || (string) $request->input('email') !== (string) $user->email;

        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'phone'            => ['required_without:email', 'nullable', 'digits_between:10,15',
                                   Rule::unique('users', 'phone')->ignore($user->id)],
            'email'            => ['nullable', 'email', 'max:255',
                                   Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => [Rule::requiredIf($sensitive), 'nullable', 'current_password'],
        ], [
            'phone.required_without'    => $t('Enter a phone number or an email — you need one to log in.',
                                              'Isi nomor HP atau email — salah satunya diperlukan untuk masuk.'),
            'phone.digits_between'      => $t('Phone number must be 10–15 digits.', 'Nomor HP harus 10–15 angka.'),
            'phone.unique'              => $t('This phone number is already used by another account.',
                                              'Nomor HP ini sudah dipakai akun lain.'),
            'email.unique'              => $t('This email is already used by another account.',
                                              'Email ini sudah dipakai akun lain.'),
            'current_password.required' => $t('Enter your current password to change your phone number or email.',
                                              'Masukkan kata sandi saat ini untuk mengubah nomor HP atau email.'),
            'current_password.current_password' => $t('Current password is incorrect.', 'Kata sandi saat ini salah.'),
        ]);

        $before   = $user->only(self::TRACKED);
        $oldPhone = $user->phone;

        $user->fill([
            'name'  => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
        ]);

        // Only the fields that actually changed go into the audit log
        $changed = array_values(array_intersect(self::TRACKED, array_keys($user->getDirty())));

        if (! $changed) {
            return redirect()->route('profile.edit')
                ->with('status', ['en' => 'No changes to save.', 'id' => 'Tidak ada perubahan.']);
        }

        $movedTickets = 0;
        DB::transaction(function () use ($user, $oldPhone, &$movedTickets) {
            $user->save();

            // Villagers own tickets via user_phone (no user_id on tickets) —
            // carry their history over so My Reports keeps showing it.
            if ($user->wasChanged('phone') && filled($oldPhone) && filled($user->phone)) {
                $movedTickets = Ticket::where('user_phone', $oldPhone)
                    ->update(['user_phone' => $user->phone]);
            }
        });

        AuditLog::log(
            'profile.updated',
            $user,
            array_intersect_key($before, array_flip($changed)),
            $user->only($changed) + ($movedTickets ? ['tickets_relinked' => $movedTickets] : [])
        );

        return redirect()->route('profile.edit')->with('status', [
            'en' => 'Profile saved.' . ($movedTickets ? " {$movedTickets} report(s) moved to your new number." : ''),
            'id' => 'Profil disimpan.' . ($movedTickets ? " {$movedTickets} laporan dipindahkan ke nomor baru Anda." : ''),
        ]);
    }
}
