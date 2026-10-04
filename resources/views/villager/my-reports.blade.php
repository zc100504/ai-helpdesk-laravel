<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>My Reports — Desa Punggul</title>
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

        .reports-wrap { max-width: 640px; margin: 0 auto; padding: 32px 20px 60px; }

        .reports-header { margin-bottom: 24px; }
        .reports-header h1 { font-family: var(--font-display); font-size: 24px; font-weight: 700; color: var(--text-primary); margin-bottom: 4px; }
        .reports-header p { font-size: 13.5px; color: var(--text-muted); }
        .reports-header .welcome { font-size: 12.5px; color: var(--text-secondary); margin-top: 6px; }

        .empty-state { text-align: center; padding: 64px 24px; }
        .empty-state .empty-icon { font-size: 40px; margin-bottom: 12px; opacity: 0.6; }
        .empty-state h3 { font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 4px; }
        .empty-state p { font-size: 13px; color: var(--text-muted); margin-bottom: 20px; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            font-family: var(--font-body); font-weight: 700; font-size: 14px;
            border: none; border-radius: var(--radius-sm); padding: 10px 20px;
            cursor: pointer; text-decoration: none; transition: var(--transition-fast);
        }
        .btn-primary { background: var(--forest); color: #fff; }
        .btn-primary:hover { background: var(--forest-mid); }

        .report-card {
            display: block;
            background: var(--cream-card);
            border: 1.5px solid var(--cream-border);
            border-radius: var(--radius-lg);
            padding: 16px 20px;
            margin-bottom: 12px;
            text-decoration: none;
            color: var(--text-primary);
            transition: var(--transition-base);
        }
        .report-card:hover {
            border-color: var(--forest-light);
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }
        .report-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .report-id {
            font-family: var(--font-mono);
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
        }
        .report-status {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: var(--radius-full);
        }
        .status-open         { background: #FEF3C7; color: #92400E; }
        .status-in_progress  { background: #DBEAFE; color: #1E40AF; }
        .status-resolved     { background: #DCFCE7; color: #166534; }
        .status-Ditangguhkan { background: var(--danger-bg); color: #991B1B; }

        .report-subject {
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 8px;
        }
        .report-meta {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: var(--text-secondary);
        }
        .resolved-indicator {
            color: var(--success);
            font-weight: 600;
        }
        .rate-prompt {
            color: var(--text-gold);
            font-weight: 700;
        }
        .rating-stars { color: var(--gold); font-size: 14px; letter-spacing: 1px; }
        .rating-stars .star-empty { color: var(--cream-border); }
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

@php
    $statusText = [
        'open'         => ['Awaiting review', 'Menunggu Verifikasi'],
        'in_progress'  => ['In progress',     'Sedang Diproses'],
        'resolved'     => ['Resolved',        'Selesai'],
        'closed'       => ['Closed',          'Ditutup'],
        'Ditangguhkan' => ['On hold',         'Ditangguhkan'],
    ];
@endphp

<div class="reports-wrap">
    <div class="reports-header">
        <x-t tag="h1" en="My Reports" id="Laporan Saya" />
        <x-t tag="p" en="Reports you have submitted" id="Laporan yang Anda ajukan" />
        <x-t tag="div" class="welcome"
             :en="'Welcome, ' . auth()->user()->name"
             :id="'Selamat datang, ' . auth()->user()->name" />
    </div>

    @if($tickets->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">📋</div>
            <x-t tag="h3" en="No reports yet" id="Belum ada laporan" />
            <x-t tag="p" en="You haven't submitted any support tickets." id="Anda belum mengajukan laporan apa pun." />
            <a href="{{ route('chat.index') }}" class="btn btn-primary"><x-t en="Ask a Question" id="Ajukan Pertanyaan" /></a>
        </div>
    @else
        @foreach($tickets as $ticket)
            @php [$statusEn, $statusId] = $statusText[$ticket->status] ?? [ucfirst($ticket->status), ucfirst($ticket->status)]; @endphp
            <a href="{{ route('my.reports.show', $ticket) }}" class="report-card">
                <div class="report-card-header">
                    <span class="report-id">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <x-t class="report-status status-{{ $ticket->status }}" :en="$statusEn" :id="$statusId" />
                </div>
                <div class="report-subject">{{ $ticket->subject }}</div>
                <div class="report-meta">
                    <span>{{ $ticket->created_at->format('d M Y') }}</span>
                    @if($ticket->rated_at)
                        <span class="rating-stars" aria-label="Rated {{ $ticket->rating }} out of 5">
                            {{ str_repeat('★', $ticket->rating) }}<span class="star-empty">{{ str_repeat('★', 5 - $ticket->rating) }}</span>
                        </span>
                    @elseif($ticket->canBeRated())
                        <x-t class="rate-prompt" en="✓ Resolved · ★ Rate this" id="✓ Selesai · ★ Beri penilaian" />
                    @elseif($ticket->status === 'resolved')
                        <x-t class="resolved-indicator" en="✓ Resolved" id="✓ Selesai" />
                    @endif
                </div>
            </a>
        @endforeach
    @endif
</div>
</body>
</html>
