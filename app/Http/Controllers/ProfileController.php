<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Villager's own profile (chat sidebar → account menu → Profil).
 * Mirrors Admin\AdminUserController::update — phone OR email. Tickets and
 * chats are owned by user_id, so a phone change doesn't touch them.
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

        $before = $user->only(self::TRACKED);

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

        // Tickets and chats belong to the account (user_id), so a phone
        // change needs nothing else moved
        $user->save();

        AuditLog::log(
            'profile.updated',
            $user,
            array_intersect_key($before, array_flip($changed)),
            $user->only($changed)
        );

        return redirect()->route('profile.edit')->with('status', [
            'en' => 'Profile saved.',
            'id' => 'Profil disimpan.',
        ]);
    }
}
