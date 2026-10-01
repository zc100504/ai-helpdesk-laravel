<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>Hantar Aduan — Desa Punggul</title>
    <style>
        body {
            background: var(--cream);
            background-image: radial-gradient(circle at 20% 80%, rgba(200,150,30,0.06) 0%, transparent 50%),
                              radial-gradient(circle at 80% 20%, rgba(44,106,79,0.06) 0%, transparent 50%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
        }

        .form-card {
            width: 100%;
            max-width: 520px;
            background: var(--cream-card);
            border: 1px solid var(--cream-border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 40px rgba(44,26,14,0.10), 0 2px 8px rgba(44,26,14,0.06);
        }

        .form-header {
            background: var(--forest);
            padding: 26px 28px 22px;
            position: relative;
            overflow: hidden;
        }
        .form-header .lang-toggle { position: absolute; top: 16px; right: 16px; z-index: 2; }
        .form-header::after {
            content: '';
            position: absolute;
            right: -20px; top: -20px;
            width: 120px; height: 120px;
            border-radius: 50%;
            background: rgba(200,150,30,0.10);
            pointer-events: none;
        }
        .form-badge {
            font-size: 11px;
            color: var(--gold-light);
            font-weight: 700;
            letter-spacing: 0.5px;
            opacity: 0.9;
            position: relative; z-index: 1;
        }
        .form-header h1 {
            font-size: 20px;
            font-weight: 700;
            color: #fff;
            margin-top: 8px;
            position: relative; z-index: 1;
        }
        .form-header p {
            font-size: 13px;
            color: rgba(255,255,255,0.7);
            margin-top: 4px;
            line-height: 1.5;
            position: relative; z-index: 1;
        }

        .form-body { padding: 26px 28px 28px; }

        .form-group { margin-bottom: 20px; }
        .form-group:last-of-type { margin-bottom: 0; }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 4px;
        }
        .form-label .required { color: var(--danger); margin-left: 2px; }
        .form-hint {
            font-size: 12.5px;
            color: var(--text-muted);
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .ai-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: linear-gradient(135deg, var(--sage) 0%, #D1EAD9 100%);
            color: var(--forest);
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: var(--radius-full);
            margin-left: 8px;
            letter-spacing: 0.3px;
        }
        .ai-summary-hint {
            font-size: 12px;
            color: var(--text-secondary);
            font-style: italic;
            margin-bottom: 8px;
        }

        .form-input, .form-textarea {
            width: 100%;
            font-family: 'Nunito', sans-serif;
            font-size: 16px;
            color: var(--text-primary);
            background: #fff;
            border: 1.5px solid var(--cream-border);
            border-radius: 10px;
            padding: 13px 15px;
            outline: none;
            transition: border-color 0.15s;
        }
        .form-input::placeholder, .form-textarea::placeholder { color: var(--text-muted); }
        .form-input:focus, .form-textarea:focus { border-color: var(--forest-mid); }
        .form-input.has-error, .form-textarea.has-error { border-color: var(--danger); }

        .form-textarea { resize: vertical; min-height: 110px; line-height: 1.6; }

        .field-error {
            font-size: 12.5px;
            color: var(--danger);
            margin-top: 6px;
        }

        .alert-error {
            background: var(--danger-bg);
            border: 1px solid #FCA5A5;
            color: #991B1B;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .submit-btn {
            width: 100%;
            background: var(--forest);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 15px 20px;
            font-family: 'Nunito', sans-serif;
            font-size: 15.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s, transform 0.1s;
            margin-top: 6px;
        }
        .submit-btn:hover { background: var(--forest-mid); }
        .submit-btn:active { transform: scale(0.98); }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 16px;
            font-size: 13px;
            color: var(--text-muted);
            text-decoration: none;
        }
        .back-link:hover { color: var(--forest); }
    </style>
</head>
<body>
    @include('partials.icons')
    <div class="form-card">
        <div class="form-header">
            @include('partials.lang-toggle')
            <span class="form-badge"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="vertical-align:-1px;margin-right:3px"><use href="#icon-home"/></svg>DESA PUNGGUL</span>
            <h1 data-lang-key="ticket-title">Hantar Aduan</h1>
            <p>Silakan lengkapi informasi di bawah ini.</p>
        </div>

        <div class="form-body">
            @if ($errors->any())
                <div class="alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('ticket.store') }}" novalidate>
                @csrf

                <div class="form-group">
                    <label class="form-label" for="user_name"><span data-lang-key="ticket-name">Nama</span><span class="required">*</span></label>
                    <input type="text" id="user_name" name="user_name"
                           class="form-input {{ $errors->has('user_name') ? 'has-error' : '' }}"
                           placeholder="Nama penuh anda"
                           value="{{ old('user_name') }}" required>
                    @error('user_name') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="user_phone" data-lang-key="ticket-phone">Nombor Telefon</label>
                    <div class="form-hint">Supaya kakitangan desa boleh hubungi anda terus (jika perlu).</div>
                    <input type="tel" id="user_phone" name="user_phone"
                           class="form-input {{ $errors->has('user_phone') ? 'has-error' : '' }}"
                           placeholder="Cth: 081234567890"
                           value="{{ old('user_phone') }}">
                    @error('user_phone') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="user_email" data-lang-key="ticket-email">Emel</label>
                    <div class="form-hint">Pilihan sahaja — tidak semua warga mempunyai emel.</div>
                    <input type="email" id="user_email" name="user_email"
                           class="form-input {{ $errors->has('user_email') ? 'has-error' : '' }}"
                           placeholder="nama@contoh.com"
                           value="{{ old('user_email') }}">
                    @error('user_email') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="subject"><span data-lang-key="ticket-subject">Perkara Aduan</span><span class="required">*</span></label>
                    <input type="text" id="subject" name="subject"
                           class="form-input {{ $errors->has('subject') ? 'has-error' : '' }}"
                           placeholder="Ringkasan pendek isu anda"
                           value="{{ old('subject', $subjectPrefill) }}" required>
                    @error('subject') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">
                        <span data-lang-key="ticket-desc">Butiran Aduan</span><span class="required">*</span>
                        @if($aiSummary)
                            <span class="ai-badge">✦ AI summarised</span>
                        @endif
                    </label>
                    @if($aiSummary)
                        <p class="ai-summary-hint">We've summarised your conversation below. Feel free to edit or add more details.</p>
                    @else
                        <div class="form-hint">Kami dah isikan berdasarkan perbualan anda dengan Sari — boleh ubah jika perlu.</div>
                    @endif
                    <textarea id="description" name="description"
                              class="form-textarea {{ $errors->has('description') ? 'has-error' : '' }}"
                              placeholder="Terangkan isu anda dengan lebih lanjut"
                              required>{{ old('description', $aiSummary ?? $descriptionPrefill) }}</textarea>
                    @error('description') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="submit-btn" data-lang-key="ticket-btn">Hantar Aduan</button>
            </form>

            <a href="{{ route('chat.index') }}" class="back-link">← <span data-lang-key="ticket-back">Kembali ke perbualan</span></a>
        </div>
    </div>
</body>
</html>
