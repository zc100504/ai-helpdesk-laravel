<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Helpdesk Desa Punggul</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .chat-container { width: 100%; max-width: 700px; height: 90vh; background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
        .chat-header { background: #1a73e8; color: white; padding: 16px 20px; border-radius: 12px 12px 0 0; display: flex; justify-content: space-between; align-items: center; }
        .chat-header h1 { font-size: 18px; }
        .chat-header a { color: white; font-size: 13px; text-decoration: none; opacity: 0.8; }
        .chat-messages { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 12px; }
        .message { max-width: 80%; padding: 10px 14px; border-radius: 12px; font-size: 14px; line-height: 1.5; }
        .message.user { align-self: flex-end; background: #1a73e8; color: white; border-bottom-right-radius: 4px; }
        .message.assistant { align-self: flex-start; background: #f1f3f4; color: #202124; border-bottom-left-radius: 4px; }
        .message .meta { font-size: 11px; margin-top: 6px; opacity: 0.7; }
        .ticket-banner { background: #fef7e0; border: 1px solid #f9ab00; border-radius: 8px; padding: 12px 16px; margin: 0 20px 12px; font-size: 13px; color: #7a5c00; }
        .ticket-banner a { color: #1a73e8; font-weight: bold; }
        .chat-input { padding: 16px; border-top: 1px solid #e0e0e0; display: flex; gap: 10px; }
        .chat-input input { flex: 1; padding: 10px 14px; border: 1px solid #dadce0; border-radius: 24px; font-size: 14px; outline: none; }
        .chat-input input:focus { border-color: #1a73e8; }
        .chat-input button { background: #1a73e8; color: white; border: none; border-radius: 24px; padding: 10px 20px; cursor: pointer; font-size: 14px; }
        .chat-input button:disabled { opacity: 0.5; cursor: not-allowed; }
        .typing { align-self: flex-start; background: #f1f3f4; border-radius: 12px; padding: 10px 14px; font-size: 13px; color: #666; }
    </style>
</head>
<body>
<div class="chat-container">
    <div class="chat-header">
        <h1>🏡 Helpdesk Desa Punggul</h1>
        <a href="{{ route('chat.reset') }}">Perbualan Baru</a>
    </div>

    <div class="chat-messages" id="chatMessages">
        @if($messages->isEmpty())
            <div class="message assistant">
                Selamat datang di Helpdesk Desa Punggul! Saya sedia membantu anda. Apa yang boleh saya bantu hari ini?
            </div>
        @else
            @foreach($messages as $msg)
                <div class="message {{ $msg->role }}">
                    {{ $msg->content }}
                    @if($msg->role === 'assistant' && $msg->confidence)
                        <div class="meta">Keyakinan: {{ round($msg->confidence * 100) }}%</div>
                    @endif
                </div>
                @if($msg->suggest_ticket)
                    <div class="ticket-banner">
                        ⚠️ Soalan anda memerlukan bantuan lanjut. <a href="#">Hantar tiket aduan</a>
                    </div>
                @endif
            @endforeach
        @endif
    </div>

    <div id="ticketBanner" style="display:none" class="ticket-banner">
        ⚠️ Soalan anda memerlukan bantuan lanjut. <a href="#">Hantar tiket aduan</a>
    </div>

    <div class="chat-input">
        <input type="text" id="messageInput" placeholder="Taip soalan anda di sini..." autocomplete="off">
        <button id="sendBtn" onclick="sendMessage()">Hantar</button>
    </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function appendMessage(role, content, confidence, suggestTicket) {
    const container = document.getElementById('chatMessages');

    const div = document.createElement('div');
    div.className = `message ${role}`;
    div.textContent = content;

    if (role === 'assistant' && confidence) {
        const meta = document.createElement('div');
        meta.className = 'meta';
        meta.textContent = `Keyakinan: ${Math.round(confidence * 100)}%`;
        div.appendChild(meta);
    }

    container.appendChild(div);

    if (suggestTicket) {
        document.getElementById('ticketBanner').style.display = 'block';
    }

    container.scrollTop = container.scrollHeight;
}

function showTyping() {
    const container = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = 'typing';
    div.id = 'typingIndicator';
    div.textContent = 'AI sedang menaip...';
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

function removeTyping() {
    const el = document.getElementById('typingIndicator');
    if (el) el.remove();
}

async function sendMessage() {
    const input = document.getElementById('messageInput');
    const btn = document.getElementById('sendBtn');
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
        appendMessage('assistant', 'Ralat rangkaian. Sila cuba lagi.');
    }

    btn.disabled = false;
    input.focus();
}

document.getElementById('messageInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') sendMessage();
});

// Scroll to bottom on load
document.getElementById('chatMessages').scrollTop = 99999;
</script>
</body>
</html>