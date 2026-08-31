<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'credential' => 'required|string',
            'password'   => 'required|string',
        ]);

        $input    = $request->input('credential');
        $password = $request->input('password');

        // Detect if input is email or phone
        $field = filter_var($input, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'phone';

        if (! Auth::attempt(
            [$field => $input, 'password' => $password],
            $request->boolean('remember')
        )) {
            return back()
                ->withInput($request->only('credential'))
                ->withErrors([
                    'credential' => 'Incorrect credentials.',
                ]);
        }

        $request->session()->regenerate();

        if (auth()->user()->role === 'admin') {
            return redirect()->intended(route('admin.tickets.index'));
        }
        if (in_array(auth()->user()->role, ['pic', 'kepala_desa'])) {
            return redirect()->intended(route('pic.tickets.index'));
        }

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
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'phone'    => $validated['phone'],
            'email'    => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role'     => 'villager',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('chat.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
