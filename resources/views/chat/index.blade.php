<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Helpdesk Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <style>
        :root {
            --cream-bubble: #F5EDE0;
        }

        body {
            background: var(--cream);
        }

        .chat-main {
            background: var(--cream);
            background-image: radial-gradient(circle at 20% 80%, rgba(200,150,30,0.06) 0%, transparent 50%),
                              radial-gradient(circle at 80% 20%, rgba(44,106,79,0.06) 0%, transparent 50%);
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 16px;
        }

        /* ── Chat sidebar content ── */
        .sidebar-topics-label {
            font-size: 12px; font-weight: 600; opacity: 0.5;
            text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px;
        }
        .sidebar-topic {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.08);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
            margin-bottom: 6px;
            cursor: pointer;
            transition: var(--transition-fast);
        }
        .sidebar-topic:hover { background: rgba(255,255,255,0.15); transform: translateX(4px); }
        .topic-icon { flex-shrink: 0; opacity: 0.85; }
        .sidebar-my-reports {
            display: block; text-align: center;
            background: rgba(200,150,30,0.2);
            color: var(--gold-light);
            border-radius: 8px; padding: 8px;
            font-size: 13px; text-decoration: none;
            margin-bottom: 6px;
        }
        .sidebar-logout-btn {
            width: 100%; background: rgba(255,255,255,0.08); color: #fff;
            border: none; padding: 6px; border-radius: 6px;
            font-size: 12px; cursor: pointer; font-family: var(--font-body);
        }
        .sidebar-login-btn {
            display: block; text-align: center;
            background: var(--gold); color: #fff;
            border-radius: 8px; padding: 8px;
            font-size: 13px; text-decoration: none; font-weight: 600;
            transition: var(--transition-fast);
        }
        .sidebar-login-btn:hover { background: var(--gold); color: #fff; transform: translateY(-1px); }
        .sidebar-login-hint { font-size: 11px; opacity: 0.5; text-align: center; margin-top: 6px; }

        .chat-container {
            width: 100%;
            max-width: 720px;
            height: 92vh;
            max-height: 780px;
            background: var(--cream-card);
            border-radius: 20px;
            border: 1px solid var(--cream-border);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
        }

        /* ── Header ── */
        .chat-header {
            background: var(--forest);
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
        }
        .chat-header::after {
            content: '';
            position: absolute;
            right: -20px; top: -20px;
            width: 120px; height: 120px;
            border-radius: 50%;
            background: rgba(200,150,30,0.10);
            pointer-events: none;
            z-index: -1;
        }
        .header-left { display: flex; align-items: center; gap: 12px; }

        .sari-avatar-lg {
            width: 44px; height: 44px;
            border-radius: 50%;
            border: 2px solid var(--gold);
            flex-shrink: 0;
            overflow: hidden;
            background: #C47D52;
        }

        .header-info h1 {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.2px;
        }
        .header-info .subtitle {
            font-size: 12px;
            color: rgba(255,255,255,0.65);
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 1px;
        }
        .online-dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            background: #4ADE80;
            display: inline-block;
            animation: pulse 2s ease-in-out infinite;
        }

        .header-right { display: flex; align-items: center; gap: 8px; }
        .village-badge {
            font-size: 11px;
            color: var(--gold-light);
            font-weight: 600;
            letter-spacing: 0.5px;
            opacity: 0.85;
        }
        .new-chat-btn {
            background: rgba(255,255,255,0.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: var(--radius-sm);
            padding: 5px 12px;
            font-size: 12px;
            font-family: var(--font-body);
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: var(--transition-fast);
            position: relative;
        }
        .new-chat-btn:hover { background: rgba(255,255,255,0.22); }

        /* ── Messages area ── */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            scroll-behavior: smooth;
        }
        .chat-messages::-webkit-scrollbar { width: 4px; }
        .chat-messages::-webkit-scrollbar-track { background: transparent; }
        .chat-messages::-webkit-scrollbar-thumb { background: var(--cream-border); border-radius: 4px; }

        /* ── Message row ── */
        .msg-row {
            display: flex;
            gap: 8px;
            align-items: flex-end;
        }
        .msg-row.user-row { flex-direction: row-reverse; }
        .msg-row.enter-right { animation: slideInRight 0.25s ease; }
        .msg-row.enter-left { animation: slideInLeft 0.25s ease; }

        .sari-avatar-sm {
            width: 30px; height: 30px;
            border-radius: 50%;
            flex-shrink: 0;
            overflow: hidden;
            background: #C47D52;
            border: 1.5px solid var(--gold);
            margin-bottom: 2px;
        }
        .sari-avatar-sm.hidden { visibility: hidden; }

        /* ── Bubbles ── */
        .message {
            max-width: 72%;
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1.65;
            color: var(--text-primary);
            position: relative;
        }
        .message.assistant {
            background: #fff;
            border: 1px solid var(--cream-border);
            border-bottom-left-radius: 4px;
            color: var(--text-primary);
        }
        .message.assistant p { margin: 0 0 6px 0; }
        .message.assistant p:last-of-type { margin-bottom: 0; }

        .message.user {
            background: var(--forest-mid);
            color: #fff;
            border-bottom-right-radius: 4px;
            align-self: flex-end;
        }

        .message-source {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
            opacity: 0.7;
        }

        /* ── Sari name label ── */
        .sari-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--gold);
            letter-spacing: 0.3px;
            margin-bottom: 3px;
            margin-left: 38px;
        }

        /* ── Date divider ── */
        .date-divider {
            text-align: center;
            font-size: 11px;
            color: var(--text-muted);
            margin: 8px 0;
            position: relative;
        }
        .date-divider::before, .date-divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 30%;
            height: 1px;
            background: var(--cream-border);
        }
        .date-divider::before { left: 0; }
        .date-divider::after { right: 0; }

        /* ── Typing indicator ── */
        .typing-indicator {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            animation: fadeIn 0.2s ease;
        }
        .typing-bubble {
            display: flex;
            gap: 4px;
            background: white;
            border: 1px solid var(--cream-border);
            border-radius: var(--radius-xl);
            padding: 10px 14px;
        }
        .typing-bubble span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--forest-mid);
            animation: bounce 1.2s ease infinite;
        }
        .typing-bubble span:nth-child(2) {
            animation-delay: 0.2s;
        }
        .typing-bubble span:nth-child(3) {
            animation-delay: 0.4s;
        }
        .typing-label {
            font-size: var(--text-sm);
            color: var(--text-muted);
            font-style: italic;
        }

        /* ── Ticket banner ── */
        .ticket-banner {
            margin: 0 16px 12px;
            background: #FFFBEB;
            border: 1px solid #FCD34D;
            border-radius: var(--radius-md);
            padding: 12px 16px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            animation: fadeUp 0.25s ease-out;
            flex-shrink: 0;
        }
        .ticket-icon {
            width: 32px; height: 32px;
            background: #FEF3C7;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            font-size: 16px;
        }
        .ticket-banner-body { flex: 1; }
        .ticket-banner-body strong {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #92400E;
            margin-bottom: 3px;
        }
        .ticket-banner-body p {
            font-size: 12px;
            color: #A16207;
            line-height: 1.5;
        }
        .ticket-btn {
            display: inline-block;
            margin-top: 8px;
            background: var(--forest);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            padding: 6px 14px;
            font-size: 12px;
            font-family: var(--font-body);
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: var(--transition-fast);
        }
        .ticket-btn:hover { background: var(--forest-deep); }

        /* ── Input area ── */
        .chat-input-area {
            padding: 12px 16px 16px;
            border-top: 1px solid var(--cream-border);
            background: var(--cream-card);
            flex-shrink: 0;
        }
        .input-row {
            display: flex;
            gap: 10px;
            align-items: center;
            background: #fff;
            border: 1.5px solid var(--cream-border);
            border-radius: 26px;
            padding: 6px 6px 6px 16px;
            transition: var(--transition-fast);
        }
        .input-row:focus-within { border-color: var(--forest); box-shadow: 0 0 0 3px rgba(26,71,49,0.12); }
        .input-row input {
            flex: 1;
            border: none;
            outline: none;
            font-family: var(--font-body);
            font-size: 14px;
            color: var(--text-primary);
            background: transparent;
        }
        .input-row input::placeholder { color: var(--text-muted); }
        .send-btn {
            background: var(--forest);
            color: #fff;
            border: none;
            border-radius: 20px;
            padding: 8px 18px;
            font-family: var(--font-body);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition-spring);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .send-btn:hover { background: var(--forest-mid); transform: scale(1.05); }
        .send-btn:active { transform: scale(0.96); }
        .send-btn:disabled { opacity: 0.45; cursor: not-allowed; transform: none; }
        .send-btn svg { width: 14px; height: 14px; fill: currentColor; }

        .input-hint {
            text-align: center;
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 8px;
        }

        /* ── Welcome message ── */
        .welcome-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1;
            gap: 12px;
            padding: 32px 20px;
            text-align: center;
        }
        .welcome-avatar {
            width: 64px; height: 64px;
            border-radius: 50%;
            border: 3px solid var(--gold);
            overflow: hidden;
            background: #C47D52;
        }
        .welcome-wrap h2 { font-size: 17px; font-weight: 700; color: var(--text-primary); }
        .welcome-wrap p { font-size: 13px; color: var(--text-muted); max-width: 300px; line-height: 1.6; }
        .quick-suggestions {
            margin-top: 24px;
            text-align: center;
        }
        .suggestions-label {
            font-size: 12px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        .suggestions-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            max-width: 400px;
            margin: 0 auto;
        }
        .suggestion-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--cream-card);
            border: 1.5px solid var(--cream-border);
            border-radius: var(--radius-full);
            padding: 8px 16px;
            font-size: 13px;
            font-family: var(--font-body);
            color: var(--text-primary);
            cursor: pointer;
            transition: var(--transition-fast);
            white-space: nowrap;
        }
        .chip-icon {
            stroke: currentColor;
            flex-shrink: 0;
            vertical-align: middle;
        }
        .suggestion-chip:hover,
        .suggestion-chip:active {
            background: var(--forest);
            color: white;
            border-color: var(--forest);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
@include('partials.icons')
<div class="chat-layout">

    {{-- ── Sidebar ── --}}
    <aside class="chat-sidebar batik-pattern">
        <div class="chat-sidebar-header">
            <div style="display:flex"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-home"/></svg></div>
            <div style="font-weight:700;font-size:15px;margin-top:4px">Desa Punggul</div>
            <div style="font-size:12px;opacity:0.6">Pusat Layanan Digital</div>
        </div>
        <div class="chat-sidebar-body">
            <div class="sidebar-topics-label">Saya bisa bantu dengan</div>
            @foreach([
                ['icon' => 'icon-document', 'label' => 'Peraturan desa'],
                ['icon' => 'icon-building', 'label' => 'Infrastruktur'],
                ['icon' => 'icon-droplet',  'label' => 'Air & sanitasi'],
                ['icon' => 'icon-health',   'label' => 'Kesehatan'],
                ['icon' => 'icon-phone',    'label' => 'Kontak & pengaduan'],
            ] as $topic)
                <div class="sidebar-topic" onclick="fillChat('{{ $topic['label'] }}')">
                    <svg class="topic-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#{{ $topic['icon'] }}"/></svg>
                    {{ $topic['label'] }}
                </div>
            @endforeach
        </div>
        <div class="chat-sidebar-footer">
            @auth
                <div style="font-size:13px;font-weight:600">{{ auth()->user()->name }}</div>
                <div style="font-size:12px;opacity:0.5;margin-bottom:8px">{{ auth()->user()->phone }}</div>
                <a href="{{ route('my.reports') }}" class="sidebar-my-reports"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="vertical-align:-2px;margin-right:4px"><use href="#icon-document"/></svg>My Reports</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="sidebar-logout-btn">Log Out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="sidebar-login-btn">Masuk / Daftar</a>
                <div class="sidebar-login-hint">untuk melacak laporan Anda</div>
            @endauth
        </div>
    </aside>

    <div class="chat-main">
    <div class="chat-mobile-bar" id="chatMobileBar">
        <a href="{{ url('/') }}" class="mobile-back-btn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
        </a>
        <div class="mobile-bar-centre">
            <div class="mobile-bar-name">Sari</div>
            <div class="mobile-bar-status">
                <span class="status-dot"></span>
                Asisten Desa Pintar
            </div>
        </div>
        @include('partials.lang-toggle')
    </div>
    <div class="chat-container">

    {{-- ── Header ── --}}
    <div class="chat-header">
        <div class="header-left">
            <div class="sari-avatar-lg">
                {!! sariAvatarSVG() !!}
            </div>
            <div class="header-info">
                <h1>Sari</h1>
                <div class="subtitle">
                    <span class="online-dot"></span>
                    Asisten Desa Pintar · Online
                </div>
            </div>
        </div>
        <div class="header-right">
            @include('partials.notif-bell')
            @include('partials.lang-toggle')
            <span class="village-badge"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="vertical-align:-2px;margin-right:3px"><use href="#icon-home"/></svg>DESA PUNGGUL</span>
            <a href="{{ route('chat.reset') }}" class="new-chat-btn">+ Baru</a>
        </div>
    </div>

    {{-- ── Messages ── --}}
    <div class="chat-messages" id="chatMessages">
        @if($messages->isEmpty())
            <div class="welcome-wrap" id="welcomeScreen">
                <div class="welcome-avatar">
                    {!! sariAvatarSVG() !!}
                </div>
                <h2>Halo! Saya Sari</h2>
                <p>Asisten pintar Desa Punggul. Saya siap membantu Anda dengan informasi desa, pengaduan, dan lebih banyak lagi.</p>
                <div class="quick-suggestions" id="quickSuggestions">
                    <p class="suggestions-label" data-lang-key="chat-suggest-label">Tanya tentang:</p>
                    <div class="suggestions-grid">
                        <button class="suggestion-chip" onclick="fillAndSend('Apa peraturan desa terbaru?')">
                            <svg class="chip-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-document"/></svg>
                            Peraturan desa
                        </button>
                        <button class="suggestion-chip" onclick="fillAndSend('Bagaimana cara melapor masalah infrastruktur?')">
                            <svg class="chip-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-building"/></svg>
                            Infrastruktur
                        </button>
                        <button class="suggestion-chip" onclick="fillAndSend('Informasi tentang air bersih dan sanitasi')">
                            <svg class="chip-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-droplet"/></svg>
                            Air &amp; sanitasi
                        </button>
                        <button class="suggestion-chip" onclick="fillAndSend('Layanan kesehatan di desa')">
                            <svg class="chip-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-health"/></svg>
                            Kesehatan
                        </button>
                        <button class="suggestion-chip" onclick="fillAndSend('Cara pengaduan dan kontak desa')">
                            <svg class="chip-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-phone"/></svg>
                            Kontak &amp; pengaduan
                        </button>
                        <button class="suggestion-chip" onclick="fillAndSend('Informasi APBDes dan anggaran desa')">
                            <svg class="chip-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-finance"/></svg>
                            Anggaran desa
                        </button>
                    </div>
                </div>
            </div>
        @else
            <div class="date-divider">Perbualan sebelum ini</div>
            @php $prevRole = null; @endphp
            @foreach($messages as $msg)
                @if($msg->role === 'assistant')
                    @if($prevRole !== 'assistant')
                        <div class="sari-label">Sari</div>
                    @endif
                    <div class="msg-row">
                        <div class="sari-avatar-sm {{ $prevRole === 'assistant' ? 'hidden' : '' }}">
                            {!! sariAvatarSVG() !!}
                        </div>
                        <div class="message assistant">
                            {!! '<p>' . str_replace(["\n\n", "\n"], ['</p><p>', '<br>'], e($msg->content)) . '</p>' !!}
                            @if(!empty($msg->sources))
                                <div class="message-source">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <use href="#icon-document"/>
                                    </svg>
                                    Sumber:
                                    {{ collect($msg->sources)
                                         ->map(fn($s) => pathinfo($s, PATHINFO_FILENAME))
                                         ->join(', ') }}
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="msg-row user-row">
                        <div class="message user">{{ $msg->content }}</div>
                    </div>
                @endif
                @if($msg->suggest_ticket)
                    <div class="ticket-banner" id="ticketBanner">
                        <div class="ticket-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#92400E" stroke-width="1.5"><use href="#icon-document"/></svg></div>
                        <div class="ticket-banner-body">
                            <strong>Tindak lanjut aduan</strong>
                            <p>Kami akan membantu menyelesaikan masalah Anda. Silakan kirim tiket pengaduan.</p>
                            <a href="{{ route('ticket.create') }}" class="ticket-btn">Kirim Tiket Aduan</a>
                        </div>
                    </div>
                @endif
                @php $prevRole = $msg->role; @endphp
            @endforeach
        @endif
    </div>

    {{-- ── Typing indicator ── --}}
    <div class="typing-indicator" id="typingIndicator" style="display:none">
        <div class="typing-bubble">
            <span></span>
            <span></span>
            <span></span>
        </div>
        <div class="typing-label">Sari sedang mengetik...</div>
    </div>

    {{-- ── Ticket banner (dynamic) ── --}}
    <div id="ticketBannerDynamic" style="display:none">
        <div class="ticket-banner">
            <div class="ticket-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#92400E" stroke-width="1.5"><use href="#icon-document"/></svg></div>
            <div class="ticket-banner-body">
                <strong>Tindak lanjut aduan</strong>
                <p>Kami akan membantu menyelesaikan masalah Anda. Silakan kirim tiket pengaduan.</p>
                <a href="{{ route('ticket.create') }}" class="ticket-btn">Kirim Tiket Aduan</a>
            </div>
        </div>
    </div>

    {{-- ── Input ── --}}
    <div class="chat-input-area">
        <div class="input-row">
            <input type="text" id="messageInput" data-lang-key="chat-input-ph" data-lang-attr="placeholder" placeholder="Tanya Sari sesuatu..." autocomplete="off">
            <button class="send-btn" id="sendBtn" onclick="sendMessage()">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                <span class="send-btn-label">Kirim</span>
            </button>
        </div>
        <div class="input-hint">Tekan Enter untuk kirim · Desa Punggul © 2026</div>
    </div>
    </div>
    </div>
</div>

{{-- ── Sari Avatar SVG Helper ── --}}
@php
function sariAvatarSVG() {
    return '<svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
        <circle cx="40" cy="40" r="40" fill="#C47D52"/>
        <!-- Hair -->
        <ellipse cx="40" cy="26" rx="20" ry="14" fill="#2C1810"/>
        <rect x="20" y="26" width="40" height="10" fill="#2C1810"/>
        <!-- Face -->
        <circle cx="40" cy="44" r="18" fill="#E8A87C"/>
        <!-- Eyes -->
        <circle cx="33" cy="40" r="2.5" fill="#2C1810"/>
        <circle cx="47" cy="40" r="2.5" fill="#2C1810"/>
        <!-- Eye shine -->
        <circle cx="34" cy="39" r="0.8" fill="white"/>
        <circle cx="48" cy="39" r="0.8" fill="white"/>
        <!-- Smile -->
        <path d="M33 48 Q40 54 47 48" stroke="#2C1810" stroke-width="1.8" fill="none" stroke-linecap="round"/>
        <!-- Cheeks -->
        <circle cx="30" cy="46" r="4" fill="#E07050" opacity="0.25"/>
        <circle cx="50" cy="46" r="4" fill="#E07050" opacity="0.25"/>
        <!-- Gold flower on hair -->
        <circle cx="55" cy="24" r="5" fill="#C8961E"/>
        <circle cx="55" cy="24" r="2.5" fill="#F4C842"/>
        <circle cx="55" cy="19" r="3" fill="#C8961E"/>
        <circle cx="60" cy="24" r="3" fill="#C8961E"/>
        <circle cx="55" cy="29" r="3" fill="#C8961E"/>
        <circle cx="50" cy="24" r="3" fill="#C8961E"/>
    </svg>';
}
@endphp

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
let lastRole = null;

function sariAvatarHTML() {
    return `<svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
        <circle cx="40" cy="40" r="40" fill="#C47D52"/>
        <ellipse cx="40" cy="26" rx="20" ry="14" fill="#2C1810"/>
        <rect x="20" y="26" width="40" height="10" fill="#2C1810"/>
        <circle cx="40" cy="44" r="18" fill="#E8A87C"/>
        <circle cx="33" cy="40" r="2.5" fill="#2C1810"/>
        <circle cx="47" cy="40" r="2.5" fill="#2C1810"/>
        <circle cx="34" cy="39" r="0.8" fill="white"/>
        <circle cx="48" cy="39" r="0.8" fill="white"/>
        <path d="M33 48 Q40 54 47 48" stroke="#2C1810" stroke-width="1.8" fill="none" stroke-linecap="round"/>
        <circle cx="30" cy="46" r="4" fill="#E07050" opacity="0.25"/>
        <circle cx="50" cy="46" r="4" fill="#E07050" opacity="0.25"/>
        <circle cx="55" cy="24" r="5" fill="#C8961E"/>
        <circle cx="55" cy="24" r="2.5" fill="#F4C842"/>
        <circle cx="55" cy="19" r="3" fill="#C8961E"/>
        <circle cx="60" cy="24" r="3" fill="#C8961E"/>
        <circle cx="55" cy="29" r="3" fill="#C8961E"/>
        <circle cx="50" cy="24" r="3" fill="#C8961E"/>
    </svg>`;
}

function formatContent(text) {
    const escaped = text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    return '<p>' + escaped.replace(/\n\n/g,'</p><p>').replace(/\n/g,'<br>') + '</p>';
}

function appendMessage(role, content, suggestTicket, sources) {
    const container = document.getElementById('chatMessages');

    // Remove welcome screen on first message
    const welcome = document.getElementById('welcomeScreen');
    if (welcome) welcome.remove();

    if (role === 'assistant') {
        // Sari label (show only when switching from user)
        if (lastRole !== 'assistant') {
            const label = document.createElement('div');
            label.className = 'sari-label';
            label.textContent = 'Sari';
            container.appendChild(label);
        }

        const row = document.createElement('div');
        row.className = 'msg-row enter-left';

        const avatarDiv = document.createElement('div');
        avatarDiv.className = 'sari-avatar-sm' + (lastRole === 'assistant' ? ' hidden' : '');
        avatarDiv.innerHTML = sariAvatarHTML();

        const bubble = document.createElement('div');
        bubble.className = 'message assistant';
        bubble.innerHTML = formatContent(content);

        if (sources && sources.length > 0) {
            const sourceDiv = document.createElement('div');
            sourceDiv.className = 'message-source';
            sourceDiv.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-document"/></svg>';
            const sourceText = document.createElement('span');
            const sourceNames = sources.map(s => s.replace(/\.[^/.]+$/, ''));
            sourceText.textContent = 'Sumber: ' + sourceNames.join(', ');
            sourceDiv.appendChild(sourceText);
            bubble.appendChild(sourceDiv);
        }

        row.appendChild(avatarDiv);
        row.appendChild(bubble);
        container.appendChild(row);

        if (suggestTicket) {
            document.getElementById('ticketBannerDynamic').style.display = 'block';
        }

    } else {
        const row = document.createElement('div');
        row.className = 'msg-row user-row enter-right';
        const bubble = document.createElement('div');
        bubble.className = 'message user';
        bubble.textContent = content;
        row.appendChild(bubble);
        container.appendChild(row);
    }

    lastRole = role;
    container.scrollTop = container.scrollHeight;
}

async function sendMessage() {
    const input  = document.getElementById('messageInput');
    const btn    = document.getElementById('sendBtn');
    const message = input.value.trim();
    if (!message) return;

    appendMessage('user', message);
    input.value = '';
    btn.disabled = true;
    document.getElementById('typingIndicator').style.display = 'flex';

    try {
        const res = await fetch('{{ route("chat.send") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ message })
        });
        const data = await res.json();
        document.getElementById('typingIndicator').style.display = 'none';
        appendMessage('assistant', data.message, data.suggest_ticket, data.sources);
    } catch (e) {
        document.getElementById('typingIndicator').style.display = 'none';
        appendMessage('assistant', 'Layanan AI tidak dapat dihubungi. Silakan coba lagi sebentar.', false, []);
    }

    btn.disabled = false;
    input.focus();
}

function fillAndSend(text) {
    const input = document.getElementById('messageInput');
    if (input) {
        input.value = text;
        input.focus();
        // Brief delay so the user sees what was typed before it sends
        setTimeout(() => sendMessage(), 300);
    }
}

function fillChat(topic) {
    const input = document.getElementById('messageInput');
    if (input) {
        input.value = topic;
        input.focus();
    }
}

document.getElementById('messageInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) sendMessage();
});

document.getElementById('chatMessages').scrollTop = 99999;
</script>
</body>
</html>
