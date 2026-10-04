<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }} — {{ $ticket->subject }} — PIC Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

<div class="admin-layout">
    @include('pic.layout')

    <main class="admin-main">
    <div class="admin-content">

    {{-- ── Flash messages ── --}}
    @if (session('success'))
        <div class="alert alert-success">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ── Back button ── --}}
    <a href="{{ route('pic.tickets.index') }}" class="back-link">← My Tickets</a>

    @php
        $prediction = $ticket->mlPrediction;
        $messages   = $ticket->conversation?->messages?->sortBy('created_at') ?? collect();

        $priorityLabels = [
            'darurat' => 'Darurat', 'tinggi' => 'Tinggi',
            'sedang'  => 'Sedang',  'rendah' => 'Rendah',
        ];
        $statusLabels = [
            'open'         => 'Open',
            'in_progress'  => 'In Progress',
            'resolved'     => 'Resolved',
            'Ditangguhkan' => 'On Hold',
        ];
        $finalCategory = $prediction?->admin_category ?? $prediction?->predicted_category;
        $finalPriority = $prediction?->admin_priority ?? $prediction?->predicted_priority;
    @endphp

    <div class="detail-layout">

        {{-- ══════════════════════ LEFT COLUMN ══════════════════════ --}}
        <div class="detail-col-left">

            {{-- Ticket header --}}
            <div class="detail-card ticket-header-card">
                <div class="ticket-header-top">
                    <span class="ticket-id">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="badge badge-{{ $ticket->status }}">
                        <span class="badge-dot"></span>{{ $statusLabels[$ticket->status] ?? ucfirst($ticket->status) }}
                    </span>
                    @if($finalPriority)
                        <span class="badge badge-priority-{{ $finalPriority }}">
                            <span class="badge-dot"></span>{{ $priorityLabels[$finalPriority] ?? ucfirst($finalPriority) }}
                        </span>
                    @endif
                    @if($ticket->escalated_to === 'kepala_desa')
                        <span class="badge badge-danger">Darurat — Escalated to Kepala Desa</span>
                    @elseif($ticket->escalated_to === 'sekretaris_desa')
                        <span class="badge badge-warning">Tinggi — Monitored by Sekretaris Desa</span>
                    @endif
                </div>
                <h1>{{ $ticket->subject }}</h1>
                <div class="ticket-header-meta">
                    <span><strong>Submitted:</strong> {{ $ticket->created_at->format('d M Y, H:i') }}</span>
                    <span><strong>Villager:</strong> {{ $ticket->user_name ?? 'Anonymous' }}</span>
                    <span><strong>Phone:</strong> {{ $ticket->user_phone ?? '—' }}</span>
                </div>
            </div>

            {{-- Conversation history --}}
            <div class="detail-card">
                <h2>Conversation History</h2>
                @if($messages->isEmpty())
                    <p class="field-row-value" style="color: var(--text-muted);">No conversation history.</p>
                @else
                    <div class="chat-transcript">
                        @foreach($messages as $msg)
                            <div class="chat-bubble-row role-{{ $msg->role }}">
                                <div class="chat-bubble role-{{ $msg->role }}">
                                    <div class="chat-bubble-label">{{ $msg->role === 'user' ? 'Villager' : 'Sari' }}</div>
                                    {{ $msg->content }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Ticket description --}}
            <div class="detail-card">
                <h2>Ticket Details</h2>
                <div class="field-row">
                    <div class="field-row-label">Subject</div>
                    <div class="field-row-value">{{ $ticket->subject }}</div>
                </div>
                <div class="field-row">
                    <div class="field-row-label">Description</div>
                    <div class="field-row-value">{{ $ticket->description }}</div>
                </div>
                <div class="field-row">
                    <div class="field-row-label">Language</div>
                    <div class="field-row-value">{{ strtoupper($ticket->language ?? '—') }}</div>
                </div>
            </div>

            {{-- AI reply generator (sentiment + tone-matched draft) --}}
            @if($ticket->status !== 'resolved')
                <div class="ai-reply-section">
                    <h3>✨ AI Reply Generator</h3>

                    {{-- Optional resolution note for context --}}
                    <div class="form-group">
                        <label class="form-label" for="resolution-context">
                            Resolution note (optional context for AI)
                        </label>
                        <textarea id="resolution-context"
                                  rows="2"
                                  maxlength="2000"
                                  placeholder="e.g. Pipa sudah diperbaiki hari ini..."
                                  class="form-input"></textarea>
                    </div>

                    <button type="button"
                            id="generate-reply-btn"
                            class="btn-ai"
                            onclick="generateAiReply()">
                        ✨ Generate AI Reply
                    </button>

                    {{-- Sentiment result --}}
                    <div id="sentiment-result"
                         class="sentiment-badge"
                         style="display:none"></div>

                    {{-- Loading state --}}
                    <div id="reply-loading" class="reply-loading" style="display:none">
                        <span class="spinner"></span>
                        Analysing complaint and generating reply...
                    </div>

                    {{-- Error state --}}
                    <div id="reply-error"
                         class="alert alert-error"
                         style="display:none"></div>

                    {{-- Generated reply --}}
                    <div id="reply-output" style="display:none">
                        <div class="tone-note" id="tone-note"></div>

                        <label class="form-label" for="reply-id">Reply in Indonesian:</label>
                        <textarea id="reply-id"
                                  class="form-input reply-textarea"
                                  rows="4"></textarea>

                        <div id="reply-en-section" style="display:none">
                            <label class="form-label" for="reply-en">Reply in English:</label>
                            <textarea id="reply-en"
                                      class="form-input reply-textarea"
                                      rows="4"></textarea>
                        </div>

                        <div class="reply-actions">
                            <button type="button"
                                    class="btn btn-primary"
                                    onclick="sendReply()">
                                📤 Use This Reply
                            </button>
                            <button type="button"
                                    class="btn btn-secondary"
                                    onclick="regenerateReply()">
                                🔄 Regenerate
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Resolution summary --}}
            @if($ticket->status === 'resolved')
                <div class="resolution-card">
                    <div class="resolution-header">✓ Resolved</div>
                    <div class="resolution-meta">
                        By: {{ $ticket->resolvedBy?->name }}
                        ({{ $ticket->resolvedBy?->department }})
                        <br>
                        At: {{ $ticket->resolved_at?->format('d M Y, H:i') }}
                    </div>
                    <div class="resolution-notes">{{ $ticket->resolution_notes }}</div>
                    @include('partials.resolution-doc', ['ticket' => $ticket])
                </div>
            @endif

        </div>

        {{-- ══════════════════════ RIGHT COLUMN ══════════════════════ --}}
        <div class="detail-col-right">

            {{-- Ticket Info --}}
            <div class="detail-card">
                <h2>Ticket Info</h2>

                <div class="field-row">
                    <div class="field-row-label">Category</div>
                    <div class="field-row-value">{{ $finalCategory ?? '—' }}</div>
                </div>

                <div class="field-row">
                    <div class="field-row-label">Priority</div>
                    <div class="field-row-value">
                        @if($finalPriority)
                            <span class="badge badge-priority-{{ $finalPriority }}">
                                <span class="badge-dot"></span>{{ $priorityLabels[$finalPriority] ?? ucfirst($finalPriority) }}
                            </span>
                        @else
                            —
                        @endif
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-row-label">Assigned To</div>
                    <div class="field-row-value">{{ auth()->user()->department }}</div>
                </div>

                <div class="field-row">
                    <div class="field-row-label">Department</div>
                    <div class="field-row-value">{{ auth()->user()->department }}</div>
                </div>
            </div>

            {{-- Action card --}}
            @if($ticket->status !== 'resolved')
                <div class="detail-card">
                    <h2>Actions</h2>

                    <form method="POST" action="{{ route('pic.tickets.status', $ticket) }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">Update Status</label>
                            <select name="status" class="form-select" required>
                                <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>
                                    In Progress
                                </option>
                                <option value="Ditangguhkan" {{ $ticket->status === 'Ditangguhkan' ? 'selected' : '' }}>
                                    On Hold (Ditangguhkan)
                                </option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-secondary btn-block">Update Status</button>
                    </form>

                    <div class="divider-or">or</div>

                    <form method="POST" action="{{ route('pic.tickets.resolve', $ticket) }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">
                                Resolution Notes <span style="color:var(--danger)">*</span>
                            </label>
                            <p class="field-hint">
                                Describe what action was taken to resolve this issue. Min. 10 characters.
                            </p>
                            <textarea name="resolution_notes" rows="4" class="form-input"
                                      placeholder="Describe the resolution action taken..."
                                      required>{{ old('resolution_notes') }}</textarea>
                            @error('resolution_notes')
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary btn-block btn-resolve"
                                onclick="return confirm('Mark this ticket as resolved?')">
                            ✓ Mark as Resolved
                        </button>
                    </form>
                </div>
            @endif

        </div>
    </div>

    </div>
    </main>
</div>

@if($ticket->status !== 'resolved')
<script>
const AI_REPLY_URL = @json(route('pic.tickets.ai-reply', $ticket));
const CSRF_TOKEN   = @json(csrf_token());

async function generateAiReply() {
    const btn       = document.getElementById('generate-reply-btn');
    const loading   = document.getElementById('reply-loading');
    const output    = document.getElementById('reply-output');
    const error     = document.getElementById('reply-error');
    const sentiment = document.getElementById('sentiment-result');

    btn.disabled = true;
    loading.style.display   = 'flex';
    output.style.display    = 'none';
    error.style.display     = 'none';
    sentiment.style.display = 'none';

    const context = document.getElementById('resolution-context').value;

    try {
        const response = await fetch(AI_REPLY_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({ resolution_note: context }),
        });

        let data = {};
        try { data = await response.json(); } catch (_) {}

        if (response.status === 429) {
            throw new Error('Too many requests — please wait a minute and try again.');
        }
        if (!response.ok || data.error) {
            throw new Error(data.error || data.message || 'Failed to generate reply');
        }

        // Sentiment badge (textContent — never inject model output as HTML)
        sentiment.textContent   = data.sentiment_emoji + ' ' + data.sentiment_label;
        sentiment.className     = 'sentiment-badge sentiment-' + data.sentiment;
        sentiment.style.display = 'inline-flex';

        document.getElementById('tone-note').textContent = data.tone_note || '';
        document.getElementById('reply-id').value = data.reply_id || '';

        const enSection = document.getElementById('reply-en-section');
        document.getElementById('reply-en').value = data.reply_en || '';
        enSection.style.display = data.reply_en ? 'block' : 'none';

        output.style.display = 'block';

    } catch (err) {
        error.textContent   = '❌ ' + err.message;
        error.style.display = 'block';
    } finally {
        btn.disabled = false;
        loading.style.display = 'none';
    }
}

function regenerateReply() {
    generateAiReply();
}

// Copy the draft into the existing resolve form's notes field
function sendReply() {
    const reply = document.getElementById('reply-id').value.trim();
    if (!reply) return;

    const resolutionField = document.querySelector('textarea[name="resolution_notes"]');
    if (resolutionField) {
        resolutionField.value = reply;
        resolutionField.scrollIntoView({ behavior: 'smooth', block: 'center' });
        resolutionField.focus();
    }
}
</script>
@endif
</body>
</html>
