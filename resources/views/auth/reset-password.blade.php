<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>Atur Kata Sandi Baru | Bantu Desa</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    @include('auth.partials.reset-styles')
</head>
<body>
    @include('partials.icons')
    <div class="split-layout">
        <div class="split-left batik-pattern">
            @include('partials.brand', ['size' => 'lg'])
            <h2 data-en="Almost there" data-id="Hampir selesai">Almost there</h2>
            <p data-en="Choose a new password with at least 8 characters."
               data-id="Pilih password baru minimal 8 karakter.">
                Choose a new password with at least 8 characters.
            </p>
        </div>

        <div class="split-right">
            @include('partials.lang-toggle')
            <div class="auth-card">
                <h1 data-en="Set New Password" data-id="Atur Password Baru">Set New Password</h1>
                <p class="sub" data-en="For account: {{ $identifier }}" data-id="Untuk akun: {{ $identifier }}">For account: {{ $identifier }}</p>

                @if ($errors->any())
                    <div class="alert-error">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('password.reset.submit') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="identifier" value="{{ $identifier }}">

                    <div class="form-group">
                        <label class="form-label" for="password"
                               data-en="New Password" data-id="Password Baru">New Password</label>
                        <input type="password" id="password" name="password"
                               class="form-input {{ $errors->has('password') ? 'has-error' : '' }}"
                               placeholder="••••••••" minlength="8" autocomplete="new-password" autofocus required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="password_confirmation"
                               data-en="Confirm New Password" data-id="Konfirmasi Password Baru">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               class="form-input {{ $errors->has('password') ? 'has-error' : '' }}"
                               placeholder="••••••••" minlength="8" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="submit-btn"
                            data-en="Reset Password" data-id="Reset Password">Reset Password</button>
                </form>

                <a href="{{ route('login') }}" class="back-link"
                   data-en="← Back to Login" data-id="← Kembali ke Login">← Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>
