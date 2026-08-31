<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Log Masuk Admin — Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <style>
        .brand-mark { display: flex; align-items: center; gap: 10px; margin-bottom: 36px; }
        .brand-logo { width: 36px; height: 36px; border-radius: 50%; background: var(--forest-mid); border: 2px solid var(--gold); display: flex; align-items: center; justify-content: center; font-size: 17px; }
        .brand-mark span { font-size: 15px; font-weight: 700; color: var(--text-primary); }

        .split-left .art { width: 200px; margin-bottom: 28px; }
        .split-left h2 { font-family: var(--font-display); font-size: 24px; font-weight: 700; margin-bottom: 10px; text-align: center; }
        .split-left > p { font-size: 14px; color: rgba(255,255,255,0.7); text-align: center; max-width: 320px; line-height: 1.6; margin-bottom: 36px; }
        .trust-list { display: flex; flex-direction: column; gap: 14px; align-self: stretch; max-width: 320px; }
        .trust-item { display: flex; align-items: center; gap: 12px; font-size: 13.5px; color: rgba(255,255,255,0.85); }
        .trust-check { width: 22px; height: 22px; border-radius: 50%; background: rgba(200,150,30,0.25); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .trust-check svg { width: 12px; height: 12px; stroke: var(--gold-light); fill: none; stroke-width: 3; }

        .auth-card { width: 100%; max-width: 380px; }
        .auth-card h1 { font-family: var(--font-display); font-size: 24px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; }
        .auth-card .sub { font-size: 13.5px; color: var(--text-muted); margin-bottom: 26px; }

        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 13.5px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; }
        .form-input {
            width: 100%; height: 48px; font-family: 'Nunito', sans-serif; font-size: 16px; color: var(--text-primary);
            background: #fff; border: 1.5px solid var(--cream-border); border-radius: var(--radius-md); padding: 0 15px;
            outline: none; transition: var(--transition-fast);
        }
        .form-input:focus { border-color: var(--forest); box-shadow: 0 0 0 3px rgba(26,71,49,0.12); }
        .form-input.has-error { border-color: var(--danger); }
        .alert-error { background: var(--danger-bg); border: 1px solid #FCA5A5; color: #991B1B; border-radius: var(--radius-md); padding: 12px 14px; font-size: 13px; margin-bottom: 18px; display: flex; gap: 8px; }

        .submit-btn {
            width: 100%; height: 48px; background: var(--forest); color: #fff; border: none; border-radius: var(--radius-lg);
            font-family: 'Nunito', sans-serif; font-size: 15px; font-weight: 700; letter-spacing: 0.3px;
            cursor: pointer; transition: var(--transition-fast); margin-top: 4px;
        }
        .submit-btn:hover { background: var(--forest-deep); transform: translateY(-1px); box-shadow: var(--shadow-lg); }
        .submit-btn:active { transform: translateY(0); }
        .auth-footer { text-align: center; margin-top: 20px; font-size: 12px; color: var(--text-muted); }
    </style>
</head>
<body>
    @include('partials.icons')
    <div class="split-layout">
        <div class="split-left">
            <div class="art">
                <svg viewBox="0 0 240 200" xmlns="http://www.w3.org/2000/svg">
                    <rect x="20" y="150" width="200" height="5" rx="2.5" fill="rgba(255,255,255,0.15)"/>
                    <rect x="78" y="96" width="84" height="56" rx="4" fill="rgba(255,255,255,0.08)" stroke="#F4C842" stroke-width="2.5"/>
                    <path d="M64 100 L120 58 L176 100 Z" fill="#C8961E"/>
                    <rect x="108" y="122" width="24" height="30" rx="2" fill="rgba(255,255,255,0.15)"/>
                    <rect x="86" y="108" width="16" height="16" rx="2" fill="#F4C842" opacity="0.6"/>
                    <rect x="138" y="108" width="16" height="16" rx="2" fill="#F4C842" opacity="0.6"/>
                </svg>
            </div>
            <h2>Portal Admin</h2>
            <p>Urus tiket aduan warga dan pantau cadangan AI di satu tempat.</p>
            <div class="trust-list">
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>
                    <span>Semua tiket disusun mengikut status &amp; keutamaan</span>
                </div>
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>
                    <span>Semak dan luluskan cadangan AI dengan pantas</span>
                </div>
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>
                    <span>Sejarah perbualan penuh untuk setiap aduan</span>
                </div>
            </div>
        </div>

        <div class="split-right">
            <div class="auth-card">
                <div class="brand-mark">
                    <span class="brand-logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.5"><use href="#icon-home"/></svg></span>
                    <span>Desa Punggul</span>
                </div>

                <h1>Log Masuk Admin</h1>
                <p class="sub">Untuk mengurus tiket aduan warga</p>

                @if ($errors->any())
                    <div class="alert-error">
                        <span>⚠️</span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.attempt') }}" novalidate>
                    @csrf

                    <div class="form-group">
                        <label class="form-label" for="email">Emel</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-input {{ $errors->has('email') ? 'has-error' : '' }}"
                            placeholder="admin@desapunggul.id"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            autofocus
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Kata Laluan</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input {{ $errors->has('password') ? 'has-error' : '' }}"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button type="submit" class="submit-btn">Log Masuk</button>
                </form>

                <div class="auth-footer">Sistem Helpdesk Desa Punggul © 2026</div>
            </div>
        </div>
    </div>
</body>
</html>
