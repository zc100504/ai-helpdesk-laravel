<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    /** Turnstile failure message in the villager's UI language */
    private function botCheckMessage(): string
    {
        return app()->getLocale() === 'en'
            ? 'Please complete the security check (are you human?) and try again.'
            : 'Selesaikan dulu pemeriksaan keamanan (bukan robot), lalu coba lagi.';
    }

    public function login(Request $request)
    {
        $request->validate([
            'credential' => 'required|string',
            'password'   => 'required|string',
        ] + Turnstile::rules($this->botCheckMessage()));

        $input    = $request->input('credential');
        $password = $request->input('password');

        // Detect if input is email or phone
        $field = filter_var($input, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'phone';

        // Check the password without logging in, so a staff account never
        // gets a session (or remember cookie) from this form
        if (! Auth::validate([$field => $input, 'password' => $password])) {
            return back()
                ->withInput($request->only('credential'))
                ->withErrors([
                    'credential' => 'Incorrect credentials.',
                ]);
        }

        $user = Auth::getLastAttempted();

        // Villagers only — admin, PIC and Kepala Desa use the admin portal
        if ($user->role !== 'villager') {
            return back()
                ->withInput($request->only('credential'))
                ->withErrors([
                    'credential' => app()->getLocale() === 'en'
                        ? 'This is a staff account. Please sign in through the admin portal.'
                        : 'Ini akun staf. Silakan masuk melalui portal admin.',
                ]);
        }

        if (! $user->isActive()) {
            return back()
                ->withInput($request->only('credential'))
                ->withErrors([
                    'credential' => app()->getLocale() === 'en'
                        ? 'This account has been deactivated. Please contact the village office.'
                        : 'Akun ini telah dinonaktifkan. Silakan hubungi kantor desa.',
                ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('chat.index'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'phone'    => 'required|digits_between:10,15|unique:users,phone',
            'email'    => 'nullable|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ] + Turnstile::rules($this->botCheckMessage()));

        $user = User::create([
            'name'     => $validated['name'],
            'phone'    => $validated['phone'],
            'email'    => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role'     => 'villager',
        ]);

        // Walk-in reports made with this phone before the account existed
        Ticket::claimByPhone($user);

        Auth::login($user);
        $request->session()->regenerate();

        // Back to the report form if that's what sent them here (login → register)
        return redirect()->intended(route('chat.index'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
