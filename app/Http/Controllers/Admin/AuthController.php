<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Staff portal (/admin/login): admin, PIC and Kepala Desa share this form;
// after sign-in each role lands on its own dashboard
class AuthController extends Controller
{
    public const STAFF_ROLES = ['admin', 'pic', 'kepala_desa'];

    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        // Staff sign in with their work email only (phone login is for villagers)
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ] + Turnstile::rules('Selesaikan dulu pemeriksaan keamanan (bukan robot), lalu coba lagi.'), [
            'email.required' => 'Masukkan email staf Anda.',
            'email.email'    => 'Masuk menggunakan email staf, bukan nomor HP.',
        ]);
        $credentials = $request->only('email', 'password');

        // Check the password without logging in, so a villager never gets a
        // session (or remember cookie) from this form
        if (! Auth::validate($credentials)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $user = Auth::getLastAttempted();

        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return back()
                ->withErrors(['email' => 'Akun ini bukan akun staf. Silakan masuk melalui halaman Masuk warga.'])
                ->onlyInput('email');
        }

        if (! $user->isActive()) {
            return back()
                ->withErrors(['email' => 'Akun ini telah dinonaktifkan. Hubungi admin desa.'])
                ->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $user->role === 'admin'
            ? redirect()->intended(route('admin.tickets.index'))
            : redirect()->intended(route('pic.tickets.index'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
