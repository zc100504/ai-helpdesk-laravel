<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }} — {{ $ticket->subject }} — Desa Punggul</title>
    <style>
        body {
            background: var(--cream);
            background-image: radial-gradient(circle at 20% 80%, rgba(200,150,30,0.06) 0%, transparent 50%),
                              radial-gradient(circle at 80% 20%, rgba(44,106,79,0.06) 0%, transparent 50%);
            min-height: 100vh;
        }

        .public-nav {
            background: var(--forest);
            padding: 14px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .public-nav .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #fff;
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 16px;
            text-decoration: none;
        }
        .public-nav .nav-brand svg { flex-shrink: 0; }
        .nav-actions { display: flex; align-items: center; gap: 16px; }
        .btn-text {
            background: none;
            border: none;
            color: rgba(255,255,255,0.75);
            font-family: var(--font-body);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition-fast);
        }
        .btn-text:hover { color: #fff; }

        .status-wrap { max-width: 560px; margin: 0 auto; padding: 32px 20px 60px; }

        .back-link {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 13px; font-weight: 700; color: var(--text-secondary);
            text-decoration: none; margin-bottom: 16px; transition: color 0.15s;
        }
        .back-link:hover { color: var(--forest); }

        /* ── Status hero ── */
        .status-hero {
            background: var(--cream-card);
            border: 1.5px solid var(--cream-border);
            border-radius: var(--radius-xl);
            padding: 32px 24px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: var(--shadow-md);
        }
        .status-icon {
            width: 56px; height: 56px;
            border-radius: 50%;
            background: var(--sage);
            color: var(--forest);
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; font-weight: 700;
            margin: 0 auto 14px;
        }
        .status-hero.status-resolved .status-icon { background: var(--success-bg); color: var(--success); }
        .status-hero.status-in_progress .status-icon { background: #DBEAFE; color: #1E40AF; }
        .status-hero.status-Ditangguhkan .status-icon { background: var(--danger-bg); color: var(--danger); }
        .status-label { font-family: var(--font-display); font-size: 19px; font-weight: 700; color: var(--text-primary); }
        .status-sub { font-size: 13px; color: var(--text-muted); margin-top: 6px; }

        /* ── Ticket details card ── */
        .details-card {
            background: var(--cream-card);
            border: 1px solid var(--cream-border);
            border-radius: var(--radius-lg);
            padding: 20px 22px;
            margin-bottom: 20px;
        }
        .field-row { margin-bottom: 14px; }
        .field-row:last-child { margin-bottom: 0; }
        .field-row-label {
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.3px; color: var(--text-muted); margin-bottom: 4px;
        }
        .field-row-value { font-size: 14px; color: var(--text-primary); line-height: 1.6; }

        /* ── Progress tracker ── */
        .progress-tracker {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 24px 0;
            position: relative;
        }
        .progress-tracker::before {
            content: '';
            position: absolute;
            top: 16px;
            left: 10%;
            right: 10%;
            height: 2px;
            background: var(--cream-border);
            z-index: 0;
        }
        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            position: relative;
            z-index: 1;
        }
        .step-dot {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 2px solid var(--cream-border);
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            transition: var(--transition-base);
        }
        .step-dot.complete {
            background: var(--forest);
            border-color: var(--forest);
            color: white;
        }
        .step-dot.active {
            background: var(--gold);
            border-color: var(--gold);
            color: white;
        }
        .step-label {
            font-size: 11px;
            color: var(--text-secondary);
            text-align: center;
            max-width: 70px;
        }

        /* ── Resolution card (public) ── */
        .resolution-card.public {
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            border-radius: var(--radius-lg);
            padding: 20px 22px;
        }
        .resolution-card.public h3 { font-size: 15px; font-weight: 700; color: #166534; margin-bottom: 10px; }
        .resolved-by { font-size: 12.5px; color: var(--text-secondary); margin-bottom: 10px; }
        .resolution-card.public .resolution-notes {
            font-size: 13.5px; color: var(--text-primary); line-height: 1.6;
            background: #fff; border-radius: var(--radius-sm); padding: 12px 14px;
        }

        /* ── Flash messages ── */
        .flash {
            border-radius: var(--radius-md); padding: 12px 14px; font-size: 13px;
            margin-bottom: 16px;
        }
        .flash-success { background: #F0FDF4; border: 1px solid #86EFAC; color: #166534; }
        .flash-error   { background: var(--danger-bg); border: 1px solid #FCA5A5; color: #991B1B; }

        /* ── Rating ── */
        .rating-section {
            background: var(--cream-card);
            border: 1px solid var(--cream-border);
            border-radius: var(--radius-lg);
            padding: 20px 22px;
            margin-top: 20px;
        }
        .rating-prompt { font-size: 15px; font-weight: 700; color: var(--text-primary); margin-bottom: 4px; }
        .rating-hint   { font-size: 12.5px; color: var(--text-muted); margin-bottom: 12px; }
        .star-rating { display: flex; gap: 6px; margin-bottom: 4px; }
        .star-btn {
            background: none; border: none; padding: 0; line-height: 1;
            font-size: 32px; color: var(--cream-border); cursor: pointer;
            transition: color 0.15s, transform 0.1s;
        }
        .star-btn:hover { transform: scale(1.1); }
        .star-btn.active,
        .star-rating:hover .star-btn.hover { color: var(--gold); }
        .star-btn:focus-visible { outline: 2px solid var(--forest-mid); outline-offset: 2px; border-radius: 4px; }
        .star-caption { font-size: 12.5px; color: var(--text-secondary); min-height: 18px; margin-bottom: 10px; }
        .rating-comment {
            width: 100%; font-family: var(--font-body); font-size: 13.5px;
            border: 1.5px solid var(--cream-border); border-radius: var(--radius-sm);
            padding: 10px 12px; resize: vertical; margin-bottom: 12px; outline: none;
        }
        .rating-comment:focus { border-color: var(--forest-mid); }
        .btn-rate {
            font-family: var(--font-body); font-weight: 700; font-size: 14px;
            background: var(--forest); color: #fff; border: none;
            border-radius: var(--radius-sm); padding: 10px 20px; cursor: pointer;
        }
        .btn-rate:disabled { opacity: 0.5; cursor: not-allowed; }
        .rating-given { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .stars-display { font-size: 20px; letter-spacing: 2px; }
        .star-filled { color: var(--gold); }
        .star-empty  { color: var(--cream-border); }
        .rating-label { font-size: 13px; font-weight: 700; color: var(--text-primary); }
        .rating-comment-display {
            width: 100%; font-size: 13.5px; color: var(--text-secondary);
            font-style: italic; margin-top: 8px;
        }
    </style>
</head>
<body>
@include('partials.icons')

<nav class="public-nav">
    <a href="{{ url('/') }}" class="nav-brand">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-home"/></svg>
        Desa Punggul
    </a>
    <div class="nav-actions">
        @include('partials.notif-bell')
        @include('partials.lang-toggle')
        <a href="{{ route('chat.index') }}" class="btn-text">← <x-t en="Back to Chat" id="Kembali ke Chat" /></a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-text"><x-t en="Log Out" id="Keluar" /></button>
        </form>
    </div>
</nav>

<div class="status-wrap">
    <a href="{{ route('my.reports') }}" class="back-link">← <x-t en="My Reports" id="Laporan Saya" /></a>

    @if (session('success'))
        <div class="flash flash-success">✅ {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="flash flash-error">⚠️ {{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">⚠️ {{ $errors->first() }}</div>
    @endif

    {{-- ── Status hero ── --}}
    <div class="status-hero status-{{ $ticket->status }}">
        <div class="status-icon">
            @if($ticket->status === 'resolved')
                ✓
            @elseif($ticket->status === 'in_progress')
                ⟳
            @elseif($ticket->status === 'Ditangguhkan')
                ⏸
            @else
                ○
            @endif
        </div>
        @php
            [$statusEn, $statusId] = [
                'open'         => ['Awaiting Review', 'Menunggu Verifikasi'],
                'in_progress'  => ['In Progress',     'Sedang Diproses'],
                'resolved'     => ['Resolved',        'Selesai'],
                'closed'       => ['Closed',          'Ditutup'],
                'Ditangguhkan' => ['On Hold',         'Ditangguhkan'],
            ][$ticket->status] ?? [$ticket->status, $ticket->status];
            $resolvedOn = $ticket->resolved_at?->format('d M Y');
        @endphp
        <x-t tag="div" class="status-label" :en="$statusEn" :id="$statusId" />
        @if($ticket->status === 'resolved')
            <x-t tag="div" class="status-sub"
                 :en="'Resolved on ' . $resolvedOn"
                 :id="'Diselesaikan pada ' . $resolvedOn" />
        @endif
    </div>

    {{-- ── Progress tracker ── --}}
    @php
        $isOpen = $ticket->status === 'open';
        $isReviewed = in_array($ticket->status, ['in_progress', 'resolved', 'Ditangguhkan']);
        $isInProgress = in_array($ticket->status, ['in_progress', 'resolved', 'Ditangguhkan']);
        $isResolved = $ticket->status === 'resolved';
    @endphp
    <div class="progress-tracker">
        <div class="progress-step">
            <div class="step-dot complete">✓</div>
            <x-t tag="div" class="step-label" en="Submitted" id="Diajukan" />
        </div>
        <div class="progress-step">
            <div class="step-dot {{ $isReviewed ? 'complete' : ($isOpen ? 'active' : '') }}">
                {{ $isReviewed ? '✓' : '2' }}
            </div>
            <x-t tag="div" class="step-label" en="Under Review" id="Diverifikasi" />
        </div>
        <div class="progress-step">
            <div class="step-dot {{ $isResolved ? 'complete' : ($isInProgress ? 'active' : '') }}">
                {{ $isResolved ? '✓' : '3' }}
            </div>
            <x-t tag="div" class="step-label" en="In Progress" id="Diproses" />
        </div>
        <div class="progress-step">
            <div class="step-dot {{ $isResolved ? 'complete' : '' }}">
                {{ $isResolved ? '✓' : '4' }}
            </div>
            <x-t tag="div" class="step-label" en="Resolved" id="Selesai" />
        </div>
    </div>

    {{-- ── Ticket details ── --}}
    <div class="details-card">
        <div class="field-row">
            <x-t tag="div" class="field-row-label" en="Reference" id="Nomor Laporan" />
            <div class="field-row-value">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</div>
        </div>
        <div class="field-row">
            <x-t tag="div" class="field-row-label" en="Subject" id="Perihal" />
            <div class="field-row-value">{{ $ticket->subject }}</div>
        </div>
        <div class="field-row">
            <x-t tag="div" class="field-row-label" en="Submitted" id="Diajukan" />
            <div class="field-row-value">{{ $ticket->created_at->format('d M Y, H:i') }}</div>
        </div>
        <div class="field-row">
            <x-t tag="div" class="field-row-label" en="Description" id="Deskripsi" />
            <div class="field-row-value">{{ $ticket->description }}</div>
        </div>
    </div>

    {{-- ── Resolution ── --}}
    @if($ticket->status === 'resolved')
        <div class="resolution-card public">
            <x-t tag="h3" en="Resolution" id="Tindakan Penyelesaian" />
            <div class="resolved-by">
                <x-t en="Resolved by:" id="Diselesaikan oleh:" /> <strong>{{ $ticket->resolvedBy?->name }}</strong>
                ({{ $ticket->resolvedBy?->department }})
            </div>
            <div class="resolution-notes">{{ $ticket->resolution_notes }}</div>
        </div>
    @endif

    {{-- ── Rating ── --}}
    @if ($ticket->rated_at)
        <div class="rating-section">
            <div class="rating-given">
                <span class="stars-display" aria-label="{{ $ticket->rating }} out of 5 stars">
                    @for ($i = 1; $i <= 5; $i++)
                        <span class="{{ $i <= $ticket->rating ? 'star-filled' : 'star-empty' }}">★</span>
                    @endfor
                </span>
                <x-t class="rating-label"
                     :en="'Your rating: ' . $ticket->rating . '/5'"
                     :id="'Penilaian Anda: ' . $ticket->rating . '/5'" />
                @if ($ticket->rating_comment)
                    <p class="rating-comment-display">"{{ $ticket->rating_comment }}"</p>
                @endif
            </div>
        </div>
    @elseif ($ticket->canBeRated())
        <div class="rating-section">
            <x-t tag="p" class="rating-prompt"
                 en="How satisfied are you with the resolution?"
                 id="Seberapa puas Anda dengan penyelesaian ini?" />
            <x-t tag="p" class="rating-hint"
                 en="Your feedback helps the village team improve."
                 id="Masukan Anda membantu tim desa menjadi lebih baik." />
            <form method="POST" action="{{ route('tickets.rate', $ticket) }}" id="rating-form">
                @csrf
                <div class="star-rating" role="radiogroup" aria-label="Rating">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" class="star-btn" data-value="{{ $i }}"
                                role="radio" aria-checked="false"
                                aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }}">★</button>
                    @endfor
                </div>
                <div class="star-caption" id="star-caption" aria-live="polite"></div>
                <input type="hidden" name="rating" id="rating-value" value="{{ old('rating') }}">
                <textarea name="rating_comment" class="rating-comment" id="rating-comment" maxlength="500" rows="3"
                          placeholder="{{ app()->getLocale() === 'en' ? 'Optional: tell us more about your experience...' : 'Opsional: ceritakan pengalaman Anda...' }}">{{ old('rating_comment') }}</textarea>
                <button type="submit" class="btn-rate" id="rating-submit" disabled><x-t en="Submit Rating" id="Kirim Penilaian" /></button>
            </form>
        </div>

        <script>
        (function () {
            const stars   = document.querySelectorAll('#rating-form .star-btn');
            const input   = document.getElementById('rating-value');
            const caption = document.getElementById('star-caption');
            const submit  = document.getElementById('rating-submit');
            const form    = document.getElementById('rating-form');
            const comment = document.getElementById('rating-comment');
            const text = {
                en: { words: ['', 'Very dissatisfied', 'Dissatisfied', 'Okay', 'Satisfied', 'Very satisfied'],
                      placeholder: 'Optional: tell us more about your experience...' },
                id: { words: ['', 'Sangat tidak puas', 'Tidak puas', 'Cukup', 'Puas', 'Sangat puas'],
                      placeholder: 'Opsional: ceritakan pengalaman Anda...' },
            };
            // Server locale at first; lang.js may switch it (stored choice / toggle)
            let lang = document.documentElement.lang === 'en' ? 'en' : 'id';

            function relabel() {
                caption.textContent = text[lang].words[Number(input.value)] || '';
                comment.placeholder = text[lang].placeholder;
            }

            function paint(value, cls) {
                stars.forEach((s, i) => s.classList.toggle(cls, i < value));
            }

            function setRating(value) {
                input.value = value;
                paint(value, 'active');
                stars.forEach((s, i) => s.setAttribute('aria-checked', String(i + 1 === value)));
                relabel();
                submit.disabled = false;
            }

            // Follow lang.js: initial stored language, then toggle clicks
            document.addEventListener('DOMContentLoaded', () => {
                lang = document.documentElement.lang === 'en' ? 'en' : 'id';
                relabel();
            });
            document.addEventListener('click', e => {
                const btn = e.target.closest('[data-lang-toggle]');
                if (btn) { lang = btn.getAttribute('data-lang-toggle'); relabel(); }
            });

            stars.forEach(star => {
                const value = Number(star.dataset.value);
                star.addEventListener('click', () => setRating(value));
                star.addEventListener('mouseenter', () => paint(value, 'hover'));
                star.addEventListener('mouseleave', () => paint(0, 'hover'));
            });

            // Restore the choice after a validation error
            if (input.value) setRating(Number(input.value));

            form.addEventListener('submit', () => { submit.disabled = true; });
        })();
        </script>
    @endif
</div>
</body>
</html>
