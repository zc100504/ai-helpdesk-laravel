<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>Lupa Kata Sandi | Bantu Desa</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    @include('auth.partials.reset-styles')
</head>
<body>
    @include('partials.icons')
    <div class="split-layout">
        <div class="split-left batik-pattern">
            @include('partials.brand', ['size' => 'lg'])
            <h2 data-en="Forgot your password?" data-id="Lupa password?">Forgot your password?</h2>
            <p data-en="No problem — we'll help you get back into your account."
               data-id="Tidak masalah — kami bantu anda masuk kembali ke akun anda.">
                No problem — we'll help you get back into your account.
            </p>
        </div>

        <div class="split-right">
            @include('partials.lang-toggle')
            <div class="auth-card">
                <h1 data-en="Reset Password" data-id="Reset Password">Reset Password</h1>
                <p class="sub"
                   data-en="Enter your email address or phone number to receive reset instructions"
                   data-id="Masukkan alamat email atau nomor HP anda untuk menerima instruksi reset">
                    Enter your email address or phone number to receive reset instructions
                </p>

                @if ($errors->any())
                    <div class="alert-error">{{ $errors->first() }}</div>
                @endif

                @if (session('success'))
                    <div class="alert-success">@include('partials.flash-text', ['msg' => session('success')])</div>
                @endif

                <form method="POST" action="{{ route('password.forgot.send') }}" novalidate>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="identifier"
                               data-en="Phone Number or Email" data-id="Nomor HP atau Email">Phone Number or Email</label>
                        <input type="text" id="identifier" name="identifier"
                               class="form-input {{ $errors->has('identifier') ? 'has-error' : '' }}"
                               placeholder="08xxxxxxxxxx or email@example.com"
                               value="{{ old('identifier') }}" autocomplete="username"
                               aria-describedby="identifier-help" autofocus required>
                        <p class="dev-note" id="identifier-help"
                           data-en="Enter your email or phone number. Phone-only accounts must visit the village office to reset passwords."
                           data-id="Masukkan email atau nomor HP anda. Akun yang hanya terdaftar dengan nomor HP harus datang ke kantor desa untuk reset password.">
                            Enter your email or phone number. Phone-only accounts must visit the village office to reset passwords.
                        </p>
                    </div>
                    <div class="form-group">@include('partials.turnstile')</div>
                    <button type="submit" class="submit-btn"
                            data-en="Send Reset Instructions" data-id="Kirim Instruksi Reset">Send Reset Instructions</button>
                </form>

                <a href="{{ route('login') }}" class="back-link"
                   data-en="← Back to Login" data-id="← Kembali ke Login">← Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>
