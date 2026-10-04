<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>Login — Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <style>
        .split-left { animation: slideInLeft 0.5s ease forwards; }
        .split-right { animation: slideInRight 0.5s ease forwards; position: relative; }
        .split-left.batik-pattern::before { animation: batikmove 8s linear infinite; }

        .split-right .lang-toggle { position: absolute; top: 20px; right: 20px; z-index: 2; }
        .split-right .lang-btn { color: var(--text-secondary); }
        .split-right .lang-btn.active { background: var(--forest); color: #fff; }

        .brand-mark { display: flex; align-items: center; gap: 10px; margin-bottom: 36px; }
        .brand-logo { width: 36px; height: 36px; border-radius: 50%; background: var(--forest-mid); border: 2px solid var(--gold); display: flex; align-items: center; justify-content: center; font-size: 17px; }
        .brand-mark span { font-size: 15px; font-weight: 700; color: var(--text-primary); }

        .split-left .art { width: 220px; margin-bottom: 28px; position: relative; z-index: 1; }
        .split-left h2 { font-family: var(--font-display); font-size: 26px; font-weight: 700; margin-bottom: 10px; text-align: center; position: relative; z-index: 1; }
        .split-left > p { font-size: 14px; color: rgba(255,255,255,0.7); text-align: center; max-width: 340px; line-height: 1.6; margin-bottom: 36px; position: relative; z-index: 1; }
        .trust-list { display: flex; flex-direction: column; gap: 14px; align-self: stretch; max-width: 340px; position: relative; z-index: 1; }
        .trust-item { display: flex; align-items: center; gap: 12px; font-size: 13.5px; color: rgba(255,255,255,0.85); }
        .trust-check { width: 22px; height: 22px; border-radius: 50%; background: rgba(200,150,30,0.25); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .trust-check svg { width: 12px; height: 12px; stroke: var(--gold-light); fill: none; stroke-width: 3; }

        .auth-card { width: 100%; max-width: 380px; }
        .auth-card h1 { font-family: var(--font-display); font-size: 26px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; }
        .auth-card .sub { font-size: 13.5px; color: var(--text-muted); margin-bottom: 26px; }

        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--text-primary); margin-bottom: 6px; }
        .form-input {
            width: 100%; height: 48px; font-family: var(--font-body); font-size: 16px; color: var(--text-primary);
            background: #fff; border: 1.5px solid var(--cream-border); border-radius: var(--radius-md); padding: 0 15px;
            outline: none; transition: var(--transition-fast);
        }
        .form-input:focus { border-color: var(--forest); box-shadow: 0 0 0 3px rgba(26,71,49,0.12); }
        .form-input.has-error { border-color: var(--danger); }
        .alert-error { background: var(--danger-bg); border: 1px solid #FCA5A5; color: #991B1B; border-radius: var(--radius-md); padding: 12px 14px; font-size: 13px; margin-bottom: 18px; }
        .alert-success { background: var(--success-bg); border: 1px solid #86EFAC; color: #166534; border-radius: var(--radius-md); padding: 12px 14px; font-size: 13px; margin-bottom: 18px; }
        .forgot-password-link { text-align: right; margin: -8px 0 18px; font-size: 13px; }
        .forgot-password-link a { color: var(--forest); font-weight: 600; text-decoration: none; }
        .forgot-password-link a:hover { text-decoration: underline; }

        .submit-btn {
            width: 100%; height: 48px; background: var(--forest); color: #fff; border: none; border-radius: var(--radius-lg);
            font-family: var(--font-body); font-size: 15px; font-weight: 700; letter-spacing: 0.3px;
            cursor: pointer; transition: var(--transition-fast); margin-top: 4px;
        }
        .submit-btn:hover { background: var(--forest-deep); transform: translateY(-1px); box-shadow: var(--shadow-lg); }
        .submit-btn:active { transform: translateY(0); }
        .switch-link { text-align: center; margin-top: 20px; font-size: 13px; color: var(--text-muted); }
        .switch-link a { color: var(--forest); font-weight: 700; text-decoration: none; }
        .back-link { display: block; text-align: center; margin-top: 12px; font-size: 12.5px; color: var(--text-muted); text-decoration: none; }
        .back-link:hover { color: var(--forest); }
    </style>
</head>
<body>
    @include('partials.icons')
    <div class="split-layout">
        <div class="split-left batik-pattern">
            @include('partials.brand', ['size' => 'lg'])
            <h2 data-en="Digital Village Service" data-id="Pelayanan Desa Digital">Digital Village Service</h2>
            <p data-en="Ask, report, and track — all in one place."
               data-id="Tanyakan, laporkan, dan pantau — semua dalam satu tempat.">
                Ask, report, and track — all in one place.
            </p>
            <div class="trust-list">
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>
                    <span data-en="Instant answers from the village knowledge base"
                          data-id="Jawaban instan dari basis pengetahuan desa">Instant answers from the village knowledge base</span>
                </div>
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>
                    <span data-en="Reports tracked until fully resolved"
                          data-id="Laporan terlacak sampai selesai">Reports tracked until fully resolved</span>
                </div>
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>
                    <span data-en="Village staff ready to help 24/7"
                          data-id="Tim desa siap membantu 24/7">Village staff ready to help 24/7</span>
                </div>
            </div>
        </div>

        <div class="split-right">
            @include('partials.lang-toggle')
            <div class="auth-card">
                <div class="auth-mobile-back">
                    <a href="{{ url('/') }}" class="mobile-back-btn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"/>
                        </svg>
                        <span>Beranda</span>
                    </a>
                </div>
                <div class="brand-mark">
                    <span class="brand-logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.5"><use href="#icon-home"/></svg></span>
                    <span>Desa Punggul</span>
                </div>

                <h1 data-en="Welcome back" data-id="Selamat Kembali">Welcome back</h1>
                <p class="sub" data-en="Log in to track your reports" data-id="Masuk untuk melacak laporan anda">Log in to track your reports</p>

                @if ($errors->any())
                    <div class="alert-error">{{ $errors->first() }}</div>
                @endif

                @if (session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="credential" data-en="Phone Number or Email" data-id="Nomor HP atau Emel">Phone Number or Email</label>
                        <input type="text" id="credential" name="credential"
                               class="form-input {{ $errors->has('credential') ? 'has-error' : '' }}"
                               placeholder="08xxxxxxxxxx or email@example.com"
                               value="{{ old('credential') }}" autocomplete="username" autofocus required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="password" data-en="Password" data-id="Kata Laluan">Password</label>
                        <input type="password" id="password" name="password" class="form-input {{ $errors->has('password') ? 'has-error' : '' }}"
                               placeholder="••••••••" autocomplete="current-password" required>
                    </div>
                    <div class="forgot-password-link">
                        <a href="{{ route('password.forgot') }}" data-en="Forgot password?" data-id="Lupa password?">Lupa password?</a>
                    </div>
                    <button type="submit" class="submit-btn" data-en="Log In" data-id="Log Masuk">Log In</button>
                </form>

                <div class="switch-link">
                    <span data-en="Don't have an account?" data-id="Belum ada akaun?">Don't have an account?</span>
                    <a href="{{ route('register') }}" data-en="Register" data-id="Daftar">Register</a>
                </div>
                <a href="{{ route('home') }}" class="back-link" data-en="← Back to homepage" data-id="← Kembali ke laman utama">← Back to homepage</a>
            </div>
        </div>
    </div>
    {{-- Language toggling is handled by js/lang.js (shared across
         villager pages) — applies data-en/data-id automatically on load. --}}
</body>
</html>
