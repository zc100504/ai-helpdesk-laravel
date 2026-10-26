<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Villager settings (chat sidebar → account menu → Pengaturan).
 * Theme and language are client-side (partials/theme-init, lang.js +
 * LanguageController) — only the password change hits the server.
 */
class SettingsController extends Controller
{
    public function edit()
    {
        return view('account.settings');
    }

    public function updatePassword(Request $request)
    {
        $t = fn ($en, $id) => app()->getLocale() === 'en' ? $en : $id;

        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'current_password.required'         => $t('Enter your current password.', 'Masukkan kata sandi saat ini.'),
            'current_password.current_password' => $t('Current password is incorrect.', 'Kata sandi saat ini salah.'),
            'password.required'                 => $t('Enter a new password.', 'Masukkan kata sandi baru.'),
            'password.min'                      => $t('New password must be at least 8 characters.', 'Kata sandi baru minimal 8 karakter.'),
            'password.confirmed'                => $t('New passwords do not match.', 'Konfirmasi kata sandi tidak cocok.'),
            'password.different'                => $t('New password must differ from the current one.', 'Kata sandi baru harus berbeda dari yang lama.'),
        ]);

        $user = $request->user();
        $user->password = Hash::make($request->password);
        // Rotating the remember token kills "remember me" cookies too
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Sign out every other device; this browser stays logged in
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        AuditLog::log('password.changed', $user);

        return redirect()->route('settings.edit')->with('status', [
            'en' => 'Password changed. Other devices have been signed out.',
            'id' => 'Kata sandi diubah. Perangkat lain telah dikeluarkan.',
        ]);
    }
}
