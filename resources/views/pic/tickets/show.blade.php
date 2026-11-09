@extends('layouts.staff', ['back' => [route('pic.tickets.index'), 'Laporan Saya']])

@section('title', '#' . str_pad($ticket->id, 3, '0', STR_PAD_LEFT) . ' ' . $ticket->subject)

@section('content')
@php
    $prediction    = $ticket->mlPrediction;
    $messages      = $ticket->conversation?->messages?->sortBy('created_at') ?? collect();
    $finalCategory = $prediction?->admin_category ?? $prediction?->predicted_category;
    $finalPriority = $prediction?->admin_priority ?? $prediction?->predicted_priority;
    $fmt = fn ($date) => $date?->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i');
@endphp

{{-- Header --}}
<div class="mb-6">
    <div class="flex flex-wrap items-center gap-2">
        <span class="font-mono text-xs font-semibold text-muted">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
        @include('partials.staff-badge', ['type' => 'status', 'value' => $ticket->status])
        @if ($finalPriority)
            @include('partials.staff-badge', ['type' => 'priority', 'value' => $finalPriority])
        @endif
        @include('partials.sla-badge', ['ticket' => $ticket])
        @if ($ticket->escalated_to === 'kepala_desa')
            <span class="bd-badge bd-tone-red">Darurat — Diteruskan ke Kepala Desa</span>
        @elseif ($ticket->escalated_to === 'sekretaris_desa')
            <span class="bd-badge bd-tone-amber">Tinggi — Dipantau Sekretaris Desa</span>
        @endif
    </div>
    <h1 class="bd-h1 mt-2 break-words">{{ $ticket->subject }}</h1>
    <p class="bd-subtitle flex flex-wrap gap-x-4 gap-y-1">
        <span>Dikirim {{ $fmt($ticket->created_at) }} WITA</span>
        <span>Warga: {{ $ticket->user_name ?? 'Tanpa nama' }}</span>
        <span>No. HP: {{ $ticket->user_phone ?? '—' }}</span>
    </p>
</div>

<div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,380px)]">

    {{-- ══════════ Left ══════════ --}}
    <div class="min-w-0 space-y-5">
        <section class="bd-card">
            <h2 class="bd-card-title">Detail Laporan</h2>
            <dl class="bd-fields mt-4">
                <div><dt>Judul</dt><dd class="font-semibold">{{ $ticket->subject }}</dd></div>
                <div><dt>Uraian</dt><dd class="leading-relaxed whitespace-pre-line">{{ $ticket->description }}</dd></div>
                <div><dt>Bahasa</dt><dd>{{ strtoupper($ticket->language ?? '—') }}</dd></div>
            </dl>
        </section>

        {{-- AI reply generator (sentiment + tone-matched draft) --}}
        @if ($ticket->canBeWorkedOnByPic())
            <section class="bd-card !border-[#1A4731]/15 dark:!border-[#8FD3AC]/15 bg-linear-to-b from-sage/60 to-surface">
                <h2 class="bd-card-title flex items-center gap-2">
                    <span class="flex size-5 text-brand">@include('partials.bantu-mark', ['size' => 20, 'color' => 'currentColor', 'cut' => 'var(--bd-cut-surface)'])</span>
                    Buat Balasan dengan AI
                </h2>

                <div class="mt-4">
                    <label class="bd-label" for="resolution-context">Catatan penyelesaian (opsional, sebagai bahan untuk AI)</label>
                    <textarea id="resolution-context" rows="2" maxlength="2000" class="bd-input"
                              placeholder="mis. Pipa sudah diperbaiki hari ini..."></textarea>
                </div>

                <button type="button" id="generate-reply-btn" onclick="generateAiReply()" class="bd-btn bd-btn-primary mt-3">
                    @include('partials.icon', ['name' => 'sparkles', 'size' => 16]) Buat Balasan AI
                </button>

                <div id="sentiment-result" class="bd-badge mt-4 ml-1" style="display:none"><span data-sentiment-icon></span><span data-sentiment-label></span></div>
                {{-- Icons the script copies into the sentiment badge --}}
                <template id="sentiment-icons">
                    <span data-for="sangat_marah">@include('partials.icon', ['name' => 'face-angry', 'size' => 14])</span>
                    <span data-for="kecewa">@include('partials.icon', ['name' => 'face-frown', 'size' => 14])</span>
                    <span data-for="netral">@include('partials.icon', ['name' => 'face-meh', 'size' => 14])</span>
                    <span data-for="sopan">@include('partials.icon', ['name' => 'face-smile', 'size' => 14])</span>
                </template>

                <div id="reply-loading" class="mt-4 items-center gap-2.5 text-[13px] text-muted" style="display:none">
                    <span class="size-4 animate-spin rounded-full border-2 border-[#1A4731]/20 dark:border-[#8FD3AC]/20 border-t-[#1A4731]" aria-hidden="true"></span>
                    Membaca laporan dan menyusun balasan...
                </div>

                <div id="reply-error" class="bd-alert bd-alert-error mt-4" style="display:none">@include('partials.icon', ['name' => 'alert-circle', 'size' => 16, 'class' => 'mt-0.5'])<span data-error-text></span></div>

                <div id="reply-output" class="mt-4 space-y-4" style="display:none">
                    <p id="tone-note" class="text-[13px] text-muted italic"></p>
                    <div>
                        <label class="bd-label" for="reply-id">Balasan dalam Bahasa Indonesia:</label>
                        <textarea id="reply-id" rows="4" class="bd-input"></textarea>
                    </div>
                    <div id="reply-en-section" style="display:none">
                        <label class="bd-label" for="reply-en">Balasan dalam Bahasa Inggris:</label>
                        <textarea id="reply-en" rows="4" class="bd-input"></textarea>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="sendReply()" class="bd-btn bd-btn-primary">@include('partials.icon', ['name' => 'send', 'size' => 15]) Pakai Balasan Ini</button>
                        <button type="button" onclick="regenerateReply()" class="bd-btn bd-btn-secondary">@include('partials.icon', ['name' => 'refresh', 'size' => 15]) Buat Ulang</button>
                    </div>
                </div>
            </section>
        @endif

        @if ($ticket->status === 'resolved')
            <section class="bd-card !border-[#1A4731]/20 dark:!border-[#8FD3AC]/20 !bg-sage/60">
                <div class="flex items-center gap-2 text-brand">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <h2 class="text-[15px] font-bold">Selesai</h2>
                </div>
                <p class="mt-1 text-[13px] text-muted">
                    Oleh {{ $ticket->resolvedBy?->name }} ({{ $ticket->resolvedBy?->department }}) · {{ $fmt($ticket->resolved_at) }} WITA
                </p>
                <p class="mt-3 text-sm leading-relaxed whitespace-pre-line">{{ $ticket->resolution_notes }}</p>
                @include('partials.resolution-doc', ['ticket' => $ticket])
            </section>
        @endif

        <section class="bd-card">
            <h2 class="bd-card-title">Riwayat Percakapan</h2>
            @if ($messages->isEmpty())
                <p class="mt-3 text-sm text-faint">Belum ada riwayat percakapan.</p>
            @else
                <div class="mt-4 flex max-h-[560px] flex-col gap-5 overflow-y-auto rounded-xl bg-page p-4">
                    @foreach ($messages as $msg)
                        @if ($msg->role === 'user')
                            <div class="flex flex-col items-end">
                                <span class="mb-1 text-[11px] font-semibold text-faint">Warga</span>
                                <div class="max-w-[80%] rounded-2xl rounded-tr-md bg-[#1A4731] px-3.5 py-2 text-sm leading-relaxed whitespace-pre-line text-white">{{ $msg->content }}</div>
                            </div>
                        @else
                            <div>
                                <span class="mb-1 flex items-center gap-1.5 text-[11px] font-semibold text-brand">
                                    <span class="flex size-4">@include('partials.bantu-mark', ['size' => 16, 'color' => 'currentColor', 'cut' => 'var(--bd-cut)'])</span>
                                    Sari
                                </span>
                                <div class="text-sm leading-relaxed whitespace-pre-line">{{ $msg->content }}</div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- ══════════ Right ══════════ --}}
    <div class="min-w-0 space-y-5">
        <section class="bd-card">
            <h2 class="bd-card-title">Info Laporan</h2>
            <dl class="bd-fields mt-4">
                <div><dt>Kategori</dt><dd>{{ $finalCategory ?? '—' }}</dd></div>
                <div>
                    <dt>Prioritas</dt>
                    <dd>
                        @if ($finalPriority)
                            @include('partials.staff-badge', ['type' => 'priority', 'value' => $finalPriority])
                        @else — @endif
                    </dd>
                </div>
                <div><dt>Ditugaskan ke</dt><dd>{{ auth()->user()->department }}</dd></div>
                <div>
                    <dt>Batas waktu</dt>
                    <dd>{{ $ticket->sla_deadline ? $fmt($ticket->sla_deadline) . ' WITA' : '—' }}</dd>
                </div>
            </dl>
        </section>

        @if ($ticket->canBeWorkedOnByPic())
            <section class="bd-card">
                <h2 class="bd-card-title">Tindakan</h2>

                <form method="POST" action="{{ route('pic.tickets.status', $ticket) }}" class="mt-4">
                    @csrf
                    <label class="bd-label" for="status">Ubah Status</label>
                    <select id="status" name="status" class="bd-input" required>
                        <option value="in_progress" @selected($ticket->status === 'in_progress')>Sedang ditangani</option>
                        <option value="Ditangguhkan" @selected($ticket->status === 'Ditangguhkan')>Ditangguhkan</option>
                    </select>
                    <button type="submit" class="bd-btn bd-btn-secondary bd-btn-block mt-3">Simpan Status</button>
                </form>

                <div class="my-5 flex items-center gap-3 text-xs font-semibold text-faint">
                    <span class="h-px flex-1 bg-line"></span>atau<span class="h-px flex-1 bg-line"></span>
                </div>

                <form method="POST" action="{{ route('pic.tickets.resolve', $ticket) }}">
                    @csrf
                    <label class="bd-label" for="resolution_notes">Catatan Penyelesaian <span class="text-red-600 dark:text-red-400">*</span></label>
                    <p class="bd-hint">Jelaskan tindakan yang dilakukan untuk menyelesaikan laporan ini. Minimal 10 karakter.</p>
                    <textarea id="resolution_notes" name="resolution_notes" rows="4" required
                              class="bd-input @error('resolution_notes') is-invalid @enderror"
                              placeholder="Jelaskan tindakan penyelesaian...">{{ old('resolution_notes') }}</textarea>
                    @error('resolution_notes') <p class="bd-error">{{ $message }}</p> @enderror
                    <button type="submit" class="bd-btn bd-btn-primary bd-btn-block mt-3"
                            onclick="return confirm('Tandai laporan ini sebagai selesai?')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        Tandai Selesai
                    </button>
                </form>
            </section>
        @elseif ($ticket->status === 'open')
            {{-- PicTicketController refuses actions until the admin approves --}}
            <div role="status" class="bd-alert bd-alert-info">
                Laporan ini menunggu persetujuan admin. Anda bisa mengubah status dan menyelesaikannya setelah admin menyetujui saran AI.
            </div>
        @endif
    </div>
</div>
@endsection

@if ($ticket->canBeWorkedOnByPic())
@push('scripts')
<script>
const AI_REPLY_URL = @json(route('pic.tickets.ai-reply', $ticket));
const CSRF_TOKEN   = @json(csrf_token());
// Sentiment → badge tone (labels come from the AI service)
const SENTIMENT_TONES = {
    sangat_marah: 'bd-tone-red',
    kecewa: 'bd-tone-amber',
    netral: 'bd-tone-gray',
    sopan: 'bd-tone-green',
};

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
            throw new Error('Terlalu banyak permintaan — tunggu satu menit lalu coba lagi.');
        }
        if (!response.ok || data.error) {
            throw new Error(data.error || data.message || 'Gagal membuat balasan');
        }

        // Sentiment badge (textContent — never inject model output as HTML)
        const faces = document.getElementById('sentiment-icons').content;
        const face  = faces.querySelector('[data-for="' + data.sentiment + '"]') || faces.querySelector('[data-for="netral"]');
        sentiment.querySelector('[data-sentiment-icon]').replaceChildren(face.firstElementChild.cloneNode(true));
        sentiment.querySelector('[data-sentiment-label]').textContent = data.sentiment_label || '';
        sentiment.className     = 'bd-badge mt-4 ml-1 ' + (SENTIMENT_TONES[data.sentiment] || 'bd-tone-gray');
        sentiment.style.display = 'inline-flex';

        document.getElementById('tone-note').textContent = data.tone_note || '';
        document.getElementById('reply-id').value = data.reply_id || '';

        const enSection = document.getElementById('reply-en-section');
        document.getElementById('reply-en').value = data.reply_en || '';
        enSection.style.display = data.reply_en ? 'block' : 'none';

        output.style.display = 'block';

    } catch (err) {
        error.querySelector('[data-error-text]').textContent = err.message;
        error.style.display = 'flex';
    } finally {
        btn.disabled = false;
        loading.style.display = 'none';
    }
}

function regenerateReply() {
    generateAiReply();
}

// Copy the draft into the resolve form's notes field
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
@endpush
@endif
