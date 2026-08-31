<!DOCTYPE html>
<html lang="ms">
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
        <a href="{{ route('chat.index') }}" class="btn-text">← Back to Chat</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-text">Log Out</button>
        </form>
    </div>
</nav>

<div class="status-wrap">
    <a href="{{ route('my.reports') }}" class="back-link">← My Reports</a>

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
        <div class="status-label">
            @switch($ticket->status)
                @case('open') Menunggu Verifikasi @break
                @case('in_progress') Sedang Diproses @break
                @case('resolved') Selesai @break
                @case('Ditangguhkan') Ditangguhkan @break
                @default {{ $ticket->status }}
            @endswitch
        </div>
        @if($ticket->status === 'resolved')
            <div class="status-sub">
                Diselesaikan pada {{ $ticket->resolved_at?->format('d M Y') }}
            </div>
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
            <div class="step-label">Submitted</div>
        </div>
        <div class="progress-step">
            <div class="step-dot {{ $isReviewed ? 'complete' : ($isOpen ? 'active' : '') }}">
                {{ $isReviewed ? '✓' : '2' }}
            </div>
            <div class="step-label">Under Review</div>
        </div>
        <div class="progress-step">
            <div class="step-dot {{ $isResolved ? 'complete' : ($isInProgress ? 'active' : '') }}">
                {{ $isResolved ? '✓' : '3' }}
            </div>
            <div class="step-label">In Progress</div>
        </div>
        <div class="progress-step">
            <div class="step-dot {{ $isResolved ? 'complete' : '' }}">
                {{ $isResolved ? '✓' : '4' }}
            </div>
            <div class="step-label">Resolved</div>
        </div>
    </div>

    {{-- ── Ticket details ── --}}
    <div class="details-card">
        <div class="field-row">
            <div class="field-row-label">Reference</div>
            <div class="field-row-value">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</div>
        </div>
        <div class="field-row">
            <div class="field-row-label">Subject</div>
            <div class="field-row-value">{{ $ticket->subject }}</div>
        </div>
        <div class="field-row">
            <div class="field-row-label">Submitted</div>
            <div class="field-row-value">{{ $ticket->created_at->format('d M Y, H:i') }}</div>
        </div>
        <div class="field-row">
            <div class="field-row-label">Description</div>
            <div class="field-row-value">{{ $ticket->description }}</div>
        </div>
    </div>

    {{-- ── Resolution ── --}}
    @if($ticket->status === 'resolved')
        <div class="resolution-card public">
            <h3>Tindakan Penyelesaian</h3>
            <div class="resolved-by">
                Diselesaikan oleh: <strong>{{ $ticket->resolvedBy?->name }}</strong>
                ({{ $ticket->resolvedBy?->department }})
            </div>
            <div class="resolution-notes">{{ $ticket->resolution_notes }}</div>
        </div>
    @endif
</div>
</body>
</html>
