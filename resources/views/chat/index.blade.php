<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Helpdesk Desa Punggul</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --green-dark:   #1A4731;
            --green-mid:    #2D6A4F;
            --green-light:  #52B788;
            --gold:         #C8961E;
            --gold-light:   #F4C842;
            --cream-bg:     #FDF6EE;
            --cream-card:   #FFFAF5;
            --cream-bubble: #F5EDE0;
            --border:       #E2CBA8;
            --text-dark:    #2C1A0E;
            --text-mid:     #5C4033;
            --text-muted:   #9C7B5E;
            --radius-lg:    14px;
            --radius-md:    10px;
            --radius-sm:    8px;
        }

        body {
            font-family: 'Nunito', sans-serif;
            background: var(--cream-bg);
            background-image: radial-gradient(circle at 20% 80%, rgba(200,150,30,0.06) 0%, transparent 50%),
                              radial-gradient(circle at 80% 20%, rgba(44,106,79,0.06) 0%, transparent 50%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .chat-container {
            width: 100%;
            max-width: 720px;
            height: 92vh;
            max-height: 780px;
            background: var(--cream-card);
            border-radius: 20px;
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 8px 40px rgba(44,26,14,0.10), 0 2px 8px rgba(44,26,14,0.06);
        }

        /* ── Header ── */
        .chat-header {
            background: var(--green-dark);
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
        @keyframes pulse {
            0%,100% { opacity: 1; }
            50% { opacity: 0.4; }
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
            font-family: 'Nunito', sans-serif;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s;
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
        .chat-messages::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

        /* ── Message row ── */
        .msg-row {
            display: flex;
            gap: 8px;
            align-items: flex-end;
            animation: slideUp 0.22s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .msg-row.user-row { flex-direction: row-reverse; }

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
            color: var(--text-dark);
            position: relative;
        }
        .message.assistant {
            background: #fff;
            border: 1px solid var(--border);
            border-bottom-left-radius: 4px;
            color: var(--text-dark);
        }
        .message.assistant p { margin: 0 0 6px 0; }
        .message.assistant p:last-of-type { margin-bottom: 0; }

        .message.user {
            background: var(--green-mid);
            color: #fff;
            border-bottom-right-radius: 4px;
            align-self: flex-end;
        }

        .message .meta {
            font-size: 11px;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--text-muted);
        }
        .confidence-pip {
            display: inline-block;
            width: 6px; height: 6px;
            border-radius: 50%;
        }
        .confidence-high { background: #22C55E; }
        .confidence-mid  { background: #F59E0B; }
        .confidence-low  { background: #EF4444; }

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
            background: var(--border);
        }
        .date-divider::before { left: 0; }
        .date-divider::after { right: 0; }

        /* ── Typing indicator ── */
        .typing-row { display: flex; gap: 8px; align-items: flex-end; animation: slideUp 0.2s ease-out; }
        .typing-bubble {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            border-bottom-left-radius: 4px;
            padding: 10px 16px;
            display: flex;
            gap: 4px;
            align-items: center;
        }
        .typing-dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            background: var(--text-muted);
            animation: typingBounce 1.2s ease-in-out infinite;
        }
        .typing-dot:nth-child(2) { animation-delay: 0.2s; }
        .typing-dot:nth-child(3) { animation-delay: 0.4s; }
        @keyframes typingBounce {
            0%,60%,100% { transform: translateY(0); opacity: 0.4; }
            30% { transform: translateY(-5px); opacity: 1; }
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
            animation: slideUp 0.25s ease-out;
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
            background: var(--green-dark);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            padding: 6px 14px;
            font-size: 12px;
            font-family: 'Nunito', sans-serif;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s;
        }
        .ticket-btn:hover { background: var(--green-mid); }

        /* ── Input area ── */
        .chat-input-area {
            padding: 12px 16px 16px;
            border-top: 1px solid var(--border);
            background: var(--cream-card);
            flex-shrink: 0;
        }
        .input-row {
            display: flex;
            gap: 10px;
            align-items: center;
            background: #fff;
            border: 1.5px solid var(--border);
            border-radius: 26px;
            padding: 6px 6px 6px 16px;
            transition: border-color 0.15s;
        }
        .input-row:focus-within { border-color: var(--green-mid); }
        .input-row input {
            flex: 1;
            border: none;
            outline: none;
            font-family: 'Nunito', sans-serif;
            font-size: 14px;
            color: var(--text-dark);
            background: transparent;
        }
        .input-row input::placeholder { color: var(--text-muted); }
        .send-btn {
            background: var(--green-dark);
            color: #fff;
            border: none;
            border-radius: 20px;
            padding: 8px 18px;
            font-family: 'Nunito', sans-serif;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s, transform 0.1s;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .send-btn:hover { background: var(--green-mid); }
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
        .welcome-wrap h2 { font-size: 17px; font-weight: 700; color: var(--text-dark); }
        .welcome-wrap p { font-size: 13px; color: var(--text-muted); max-width: 300px; line-height: 1.6; }
        .suggestion-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            margin-top: 4px;
        }
        .chip {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 6px 14px;
            font-size: 12px;
            color: var(--green-dark);
            cursor: pointer;
            font-family: 'Nunito', sans-serif;
            font-weight: 600;
            transition: background 0.15s, border-color 0.15s;
        }
        .chip:hover { background: var(--cream-bg); border-color: var(--green-mid); }
    </style>
</head>
<body>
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
                    Pembantu Desa Pintar · Dalam Talian
                </div>
            </div>
        </div>
        <div class="header-right">
            <span class="village-badge">🏡 DESA PUNGGUL</span>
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
                <h2>Halo! Saya Sari 👋</h2>
                <p>Pembantu pintar Desa Punggul. Saya sedia membantu anda dengan maklumat desa, pengaduan, dan lebih banyak lagi.</p>
                <div class="suggestion-chips">
                    <button class="chip" onclick="sendChip('Bagaimana cara membuat pengaduan?')">Cara pengaduan</button>
                    <button class="chip" onclick="sendChip('Apa email rasmi desa?')">Email desa</button>
                    <button class="chip" onclick="sendChip('Siapa yang boleh saya hubungi?')">Hubungi kami</button>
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
                            @if($msg->confidence)
                                @php
                                    $pct = round($msg->confidence * 100);
                                    $pip = $pct >= 70 ? 'confidence-high' : ($pct >= 50 ? 'confidence-mid' : 'confidence-low');
                                @endphp
                                <div class="meta">
                                    <span class="confidence-pip {{ $pip }}"></span>
                                    Keyakinan: {{ $pct }}%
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
                        <div class="ticket-icon">📋</div>
                        <div class="ticket-banner-body">
                            <strong>Aduan Memerlukan Perhatian Lanjut</strong>
                            <p>Sari tidak dapat menjawab soalan ini sepenuhnya. Hantar tiket supaya kakitangan desa dapat membantu anda terus.</p>
                            <a href="#" class="ticket-btn">Hantar Tiket Aduan</a>
                        </div>
                    </div>
                @endif
                @php $prevRole = $msg->role; @endphp
            @endforeach
        @endif
    </div>

    {{-- ── Ticket banner (dynamic) ── --}}
    <div id="ticketBannerDynamic" style="display:none">
        <div class="ticket-banner">
            <div class="ticket-icon">📋</div>
            <div class="ticket-banner-body">
                <strong>Aduan Memerlukan Perhatian Lanjut</strong>
                <p>Sari tidak dapat menjawab soalan ini sepenuhnya. Hantar tiket supaya kakitangan desa dapat membantu anda terus.</p>
                <a href="#" class="ticket-btn">Hantar Tiket Aduan</a>
            </div>
        </div>
    </div>

    {{-- ── Input ── --}}
    <div class="chat-input-area">
        <div class="input-row">
            <input type="text" id="messageInput" placeholder="Tanya Sari sesuatu..." autocomplete="off">
            <button class="send-btn" id="sendBtn" onclick="sendMessage()">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                Hantar
            </button>
        </div>
        <div class="input-hint">Tekan Enter untuk hantar · Desa Punggul © 2026</div>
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

function appendMessage(role, content, confidence, suggestTicket) {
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
        row.className = 'msg-row';

        const avatarDiv = document.createElement('div');
        avatarDiv.className = 'sari-avatar-sm' + (lastRole === 'assistant' ? ' hidden' : '');
        avatarDiv.innerHTML = sariAvatarHTML();

        const bubble = document.createElement('div');
        bubble.className = 'message assistant';
        bubble.innerHTML = formatContent(content);

        if (confidence) {
            const pct = Math.round(confidence * 100);
            const pip = pct >= 70 ? 'confidence-high' : (pct >= 50 ? 'confidence-mid' : 'confidence-low');
            const meta = document.createElement('div');
            meta.className = 'meta';
            meta.innerHTML = `<span class="confidence-pip ${pip}"></span> Keyakinan: ${pct}%`;
            bubble.appendChild(meta);
        }

        row.appendChild(avatarDiv);
        row.appendChild(bubble);
        container.appendChild(row);

        if (suggestTicket) {
            document.getElementById('ticketBannerDynamic').style.display = 'block';
        }

    } else {
        const row = document.createElement('div');
        row.className = 'msg-row user-row';
        const bubble = document.createElement('div');
        bubble.className = 'message user';
        bubble.textContent = content;
        row.appendChild(bubble);
        container.appendChild(row);
    }

    lastRole = role;
    container.scrollTop = container.scrollHeight;
}

function showTyping() {
    const container = document.getElementById('chatMessages');
    const row = document.createElement('div');
    row.className = 'typing-row';
    row.id = 'typingIndicator';

    const avatarDiv = document.createElement('div');
    avatarDiv.className = 'sari-avatar-sm';
    avatarDiv.innerHTML = sariAvatarHTML();

    const bubble = document.createElement('div');
    bubble.className = 'typing-bubble';
    bubble.innerHTML = '<div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div>';

    row.appendChild(avatarDiv);
    row.appendChild(bubble);
    container.appendChild(row);
    container.scrollTop = container.scrollHeight;
}

function removeTyping() {
    const el = document.getElementById('typingIndicator');
    if (el) el.remove();
}

async function sendMessage() {
    const input  = document.getElementById('messageInput');
    const btn    = document.getElementById('sendBtn');
    const message = input.value.trim();
    if (!message) return;

    appendMessage('user', message);
    input.value = '';
    btn.disabled = true;
    showTyping();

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
        removeTyping();
        appendMessage('assistant', data.message, data.confidence, data.suggest_ticket);
    } catch (e) {
        removeTyping();
        appendMessage('assistant', 'Ralat rangkaian. Sila pastikan perkhidmatan AI sedang berjalan dan cuba lagi.', null, false);
    }

    btn.disabled = false;
    input.focus();
}

function sendChip(text) {
    document.getElementById('messageInput').value = text;
    sendMessage();
}

document.getElementById('messageInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) sendMessage();
});

document.getElementById('chatMessages').scrollTop = 99999;
</script>
</body>
</html>