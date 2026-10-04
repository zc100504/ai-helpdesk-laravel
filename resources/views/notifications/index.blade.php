@php
    $role      = auth()->user()->role;
    $isStaff   = in_array($role, ['admin', 'pic', 'kepala_desa'], true);
    $hasUnread = $notifications->contains(fn ($n) => ! $n->is_read);
@endphp
<!DOCTYPE html>
<html lang="{{ $isStaff ? 'id' : app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>Notifications — Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @unless($isStaff)
    {{-- Villager shell — same nav as villager/my-reports --}}
    <style>
        body { background: var(--cream); min-height: 100vh; }
        .public-nav { background: var(--forest); padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; }
        .public-nav .nav-brand { display: flex; align-items: center; gap: 10px; color: #fff; font-family: var(--font-display); font-weight: 700; font-size: 16px; text-decoration: none; }
        .nav-actions { display: flex; align-items: center; gap: 16px; }
        .btn-text { background: none; border: none; color: rgba(255,255,255,0.75); font-family: var(--font-body); font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .btn-text:hover { color: #fff; }
        .notif-wrap { max-width: 680px; margin: 0 auto; padding: 32px 16px 60px; }
        @media (max-width: 480px) { .public-nav { padding: 12px 16px; } .nav-actions { gap: 10px; } }
    </style>
    @endunless
</head>
<body>
@include('partials.icons')

@if($isStaff)
<div class="admin-layout">
    @if($role === 'admin')
        @include('admin.partials.sidebar')
    @else
        @include('pic.layout')
    @endif
    <main class="admin-main">
    <div class="admin-content" style="max-width: 760px;">
@else
<nav class="public-nav">
    <a href="{{ url('/') }}" class="nav-brand">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-home"/></svg>
        Desa Punggul
    </a>
    <div class="nav-actions">
        @include('partials.lang-toggle')
        <a href="{{ route('my.reports') }}" class="btn-text">← <x-t en="My Reports" id="Laporan Saya" /></a>
    </div>
</nav>
<div class="notif-wrap">
@endif

    @if (session('success'))
        <div class="alert alert-success">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="page-header" style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; flex-wrap:wrap;">
        <div>
            <h1>@if($isStaff) Notifications @else <x-t en="Notifications" id="Notifikasi" /> @endif</h1>
            <p class="page-subtitle">
                @if($isStaff)
                    {{ $notifications->total() }} notifikasi
                @else
                    {{ $notifications->total() }} <x-t en="notifications" id="notifikasi" />
                @endif
            </p>
        </div>
        @if($hasUnread)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    @if($isStaff) Mark All Read @else <x-t en="Mark All Read" id="Tandai Semua Dibaca" /> @endif
                </button>
            </form>
        @endif
    </div>

    @if($notifications->isEmpty())
        <div class="table-card">
            <div class="empty-state">
                <div class="empty-icon">🔔</div>
                <h3>@if($isStaff) No notifications yet @else <x-t en="No notifications yet" id="Belum ada notifikasi" /> @endif</h3>
                <p>@if($isStaff) Ticket, SLA and ML updates will appear here. @else <x-t en="Updates about your reports will appear here." id="Kabar terbaru tentang laporan Anda akan muncul di sini." /> @endif</p>
            </div>
        </div>
    @else
        <div class="notif-list">
            @foreach($notifications as $notif)
                {{-- POST marks it read, then redirects to its link --}}
                <form method="POST" action="{{ route('notifications.read', $notif) }}">
                    @csrf
                    <button type="submit"
                            class="notif-item {{ $notif->is_read ? '' : 'unread' }} {{ in_array($notif->priority, ['urgent', 'high'], true) ? 'priority-' . $notif->priority : '' }}">
                        <span class="notif-icon" aria-hidden="true">{{ $notif->icon }}</span>
                        <span class="notif-content">
                            <span class="notif-title" style="display:block">{{ $notif->title }}</span>
                            <span class="notif-message" style="display:block">{{ $notif->message }}</span>
                            <span class="notif-time" title="{{ $notif->created_at->setTimezone('Asia/Makassar')->format('d M Y H:i') }} WITA">
                                {{ $notif->created_at->locale($isStaff ? 'id' : app()->getLocale())->diffForHumans() }}
                            </span>
                        </span>
                        @unless($notif->is_read)
                            <span class="notif-dot" aria-label="Unread"></span>
                        @endunless
                    </button>
                </form>
            @endforeach
        </div>

        @if($notifications->hasPages())
            <div class="pagination-bar">
                @if($notifications->onFirstPage())
                    <span class="page-link disabled">‹ Prev</span>
                @else
                    <a href="{{ $notifications->previousPageUrl() }}" class="page-link">‹ Prev</a>
                @endif

                <span class="page-link dots">{{ $notifications->currentPage() }} / {{ $notifications->lastPage() }}</span>

                @if($notifications->hasMorePages())
                    <a href="{{ $notifications->nextPageUrl() }}" class="page-link">Next ›</a>
                @else
                    <span class="page-link disabled">Next ›</span>
                @endif
            </div>
        @endif
    @endif

@if($isStaff)
    </div>
    </main>
</div>
@else
</div>
@endif
</body>
</html>
