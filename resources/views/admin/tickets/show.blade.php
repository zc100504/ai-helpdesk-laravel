@extends('layouts.staff', ['back' => [route('admin.tickets.index'), 'Laporan Masuk']])

@section('title', '#' . str_pad($ticket->id, 3, '0', STR_PAD_LEFT) . ' ' . $ticket->subject)

@section('content')
@php
    $en = $lang === 'en';
    $prediction = $ticket->mlPrediction;
    $messages   = $ticket->conversation?->messages?->sortBy('created_at') ?? collect();
    $fmt = fn ($date) => $date?->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i');

    // SLA — deadline shown/entered in Bali time (WITA); stored UTC
    $wita = \App\Http\Controllers\Admin\AdminTicketController::LOCAL_TZ;
    $slaLocked = in_array($ticket->status, \App\Services\SlaService::CLOSED_STATUSES, true);

    $categories = [
        // 9 consolidated categories — must match the fine-tuned model's
        // label encoder (services/category_mapping.py)
        'Infrastruktur dan Pemukiman Desa',
        'Air Bersih dan Sanitasi',
        'Energi dan Penerangan',
        'Lingkungan Hidup',
        'Kesehatan dan Kesejahteraan',
        'Tata Kelola dan Keadilan',
        'Ekonomi dan Koperasi',
        'Pendidikan dan Pemberdayaan',
        'Kelembagaan Desa',
    ];
    $confidence = fn ($value) => round($value * 100);
@endphp

{{-- Header --}}
<div class="mb-6">
    <div class="flex flex-wrap items-center gap-2">
        <span class="font-mono text-xs font-semibold text-muted">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
        @include('partials.staff-badge', ['type' => 'status', 'value' => $ticket->status])
        @include('partials.sla-badge', ['ticket' => $ticket])
    </div>
    <h1 class="bd-h1 mt-2 break-words">{{ $ticket->subject }}</h1>
    <p class="bd-subtitle flex flex-wrap gap-x-4 gap-y-1">
        <span>Dikirim {{ $fmt($ticket->created_at) }} WITA</span>
        @if ($ticket->user_name)<span>{{ $ticket->user_name }}</span>@endif
        @if ($ticket->user_email)<span>{{ $ticket->user_email }}</span>@endif
    </p>
</div>

<div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,380px)]">

    {{-- ══════════ Left ══════════ --}}
    <div class="min-w-0 space-y-5">

        <section class="bd-card">
            <h2 class="bd-card-title">{{ $en ? 'Ticket Details' : 'Detail Laporan' }}</h2>
            <dl class="bd-fields mt-4">
                <div><dt>Judul</dt><dd class="font-semibold">{{ $ticket->subject }}</dd></div>
                <div><dt>Uraian</dt><dd class="leading-relaxed whitespace-pre-line">{{ $ticket->description }}</dd></div>
                <div><dt>Bahasa</dt><dd>{{ strtoupper($ticket->language ?? '—') }}</dd></div>
            </dl>
        </section>

        @if ($ticket->status === 'resolved')
            <section class="bd-card !border-[#1A4731]/20 dark:!border-[#8FD3AC]/20 !bg-sage/60">
                <div class="flex items-center gap-2 text-brand">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <h2 class="text-[15px] font-bold">Selesai</h2>
                </div>
                <p class="mt-1 text-[13px] text-muted">
                    Oleh {{ $ticket->resolvedBy?->name ?? '—' }}@if ($ticket->resolvedBy?->department) ({{ $ticket->resolvedBy->department }})@endif
                    · {{ $fmt($ticket->resolved_at) ?? '—' }} WITA
                </p>
                <p class="mt-3 text-sm leading-relaxed whitespace-pre-line">{{ $ticket->resolution_notes }}</p>
                @include('partials.resolution-doc', ['ticket' => $ticket])
            </section>
        @endif

        <section class="bd-card">
            <h2 class="bd-card-title">{{ $en ? 'Conversation History' : 'Riwayat Percakapan' }}</h2>
            @if ($messages->isEmpty())
                <p class="mt-3 text-sm text-faint">Belum ada riwayat percakapan.</p>
            @else
                {{-- Same look as the chat: Sari as plain text, the villager in a green bubble --}}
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
                                @if ($msg->confidence !== null || $msg->attempt > 1)
                                    <p class="mt-1 text-[11px] text-faint">
                                        @if ($msg->confidence !== null) Tingkat keyakinan Sari: {{ $confidence($msg->confidence) }}% @endif
                                        @if ($msg->attempt > 1) · Percobaan ke-{{ $msg->attempt }} @endif
                                    </p>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- ══════════ Right ══════════ --}}
    <div class="min-w-0 space-y-5">

        {{-- AI suggestion --}}
        <section class="bd-card">
            <div class="flex items-center justify-between gap-2">
                <h2 class="bd-card-title">{{ $en ? 'AI Recommendation' : 'Saran AI' }}</h2>
                @if ($prediction)
                    @include('partials.staff-badge', ['type' => 'ml', 'value' => $prediction->status])
                @endif
            </div>

            @if (! $prediction)
                <p class="mt-3 text-sm text-faint">Belum ada saran AI untuk laporan ini.</p>
            @else
                <dl class="bd-fields mt-4">
                    <div><dt>Kategori</dt><dd>{{ $prediction->predicted_category ?? '—' }}</dd></div>
                    <div>
                        <dt>Prioritas</dt>
                        <dd>
                            @if ($prediction->predicted_priority)
                                @include('partials.staff-badge', ['type' => 'priority', 'value' => $prediction->predicted_priority])
                            @else — @endif
                        </dd>
                    </div>
                    <div><dt>Bagian penanggung jawab</dt><dd>{{ $prediction->predicted_pic ?? '—' }}</dd></div>
                    @foreach ([
                        ['Akurasi kategori otomatis', $prediction->confidence_category],
                        ['Akurasi prioritas otomatis', $prediction->confidence_priority],
                    ] as [$label, $value])
                        @continue($value === null)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd class="flex items-center gap-3">
                                <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-hover">
                                    <span class="block h-full rounded-full bg-[#2D6A4F]" style="width: {{ $confidence($value) }}%"></span>
                                </span>
                                <span class="w-10 text-right text-[13px] font-semibold tabular-nums">{{ $confidence($value) }}%</span>
                            </dd>
                        </div>
                    @endforeach
                </dl>

                @if ($prediction->status === 'overridden')
                    <div class="mt-4 rounded-xl border border-violet-200 dark:border-violet-400/25 bg-violet-50/60 dark:bg-violet-500/10 p-4">
                        <p class="text-xs font-bold text-violet-800 dark:text-violet-300">Diubah admin</p>
                        <dl class="bd-fields mt-2">
                            <div><dt>Kategori dari admin</dt><dd>{{ $prediction->admin_category ?? '—' }}</dd></div>
                            <div>
                                <dt>Prioritas dari admin</dt>
                                <dd>
                                    @if ($prediction->admin_priority)
                                        @include('partials.staff-badge', ['type' => 'priority', 'value' => $prediction->admin_priority])
                                    @else — @endif
                                </dd>
                            </div>
                            <div><dt>Bagian dari admin</dt><dd>{{ $prediction->admin_pic ?? '—' }}</dd></div>
                        </dl>
                    </div>
                @endif
            @endif
        </section>

        {{-- Decision --}}
        @if ($prediction && $prediction->status === 'pending')
            <section class="bd-card">
                <h2 class="bd-card-title">{{ $en ? 'Admin Decision' : 'Keputusan Admin' }}</h2>
                <form method="POST" action="{{ route('admin.tickets.approve', $ticket) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="bd-btn bd-btn-primary bd-btn-block">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        Setujui Saran AI
                    </button>
                </form>

                <div class="my-4 flex items-center gap-3 text-xs font-semibold text-faint">
                    <span class="h-px flex-1 bg-line"></span>atau ubah saran<span class="h-px flex-1 bg-line"></span>
                </div>

                <form method="POST" action="{{ route('admin.tickets.override', $ticket) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="bd-label" for="admin_category">Kategori</label>
                        <select id="admin_category" name="admin_category" class="bd-input" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected($category === $prediction->predicted_category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="bd-label" for="admin_priority">Prioritas</label>
                        <select id="admin_priority" name="admin_priority" class="bd-input" required>
                            <option value="darurat">Darurat</option>
                            <option value="tinggi">Tinggi</option>
                            <option value="sedang">Sedang</option>
                            <option value="rendah">Rendah</option>
                        </select>
                    </div>
                    <div>
                        <label class="bd-label" for="admin_pic">Bagian penanggung jawab</label>
                        <select id="admin_pic" name="admin_pic" class="bd-input" required>
                            <option value="Kasi Pelayanan">Kasi Pelayanan</option>
                            <option value="Kasi Pemerintahan">Kasi Pemerintahan</option>
                            <option value="Kasi Kesejahteraan">Kasi Kesejahteraan</option>
                            <option value="Sekretaris Desa">Sekretaris Desa</option>
                        </select>
                    </div>
                    <button type="submit" class="bd-btn bd-btn-secondary bd-btn-block">Simpan Perubahan Saran</button>
                </form>
            </section>
        @elseif ($prediction && in_array($prediction->status, ['approved', 'overridden']))
            @php
                $finalCategory = $prediction->admin_category ?? $prediction->predicted_category;
                $finalPriority = $prediction->admin_priority ?? $prediction->predicted_priority;
                $finalPic      = $prediction->admin_pic ?? $prediction->predicted_pic;
            @endphp
            <section class="bd-card !border-[#1A4731]/20 dark:!border-[#8FD3AC]/20">
                <div class="flex items-center gap-2 text-brand">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/></svg>
                    <h2 class="text-[15px] font-bold">Keputusan dicatat</h2>
                </div>
                <p class="mt-1 text-[13px] text-muted">{{ $fmt($prediction->updated_at) }} WITA</p>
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
                    <div><dt>Bagian penanggung jawab</dt><dd>{{ $finalPic ?? '—' }}</dd></div>
                </dl>
            </section>
        @endif

        {{-- Villager account that owns the ticket (tickets.user_id) — what My
             Reports, ratings and villager notifications go by. user_phone is
             only the contact number. --}}
        <section class="bd-card">
            <h2 class="bd-card-title">{{ $en ? 'Villager Account' : 'Akun Warga' }}</h2>
            <dl class="bd-fields mt-4">
                <div><dt>No. HP kontak</dt><dd>{{ $ticket->user_phone ?: '—' }}</dd></div>
                @if ($ticket->user)
                    <div>
                        <dt>Tertaut ke</dt>
                        <dd>
                            <a href="{{ route('admin.users.edit', $ticket->user) }}" class="bd-link">{{ $ticket->user->name }}</a>
                            <span class="text-faint">· {{ $ticket->user->phone ?? $ticket->user->email }}</span>
                        </dd>
                    </div>
                @endif
            </dl>

            @if ($ticket->user)
                <form method="POST" action="{{ route('admin.tickets.account.unlink', $ticket) }}" class="mt-4"
                      onsubmit="return confirm(@js('Lepas tautan laporan ini? Laporan akan hilang dari Laporan Saya milik ' . $ticket->user->name . '.'))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bd-btn bd-btn-secondary bd-btn-block">Lepas Tautan Akun</button>
                </form>
            @else
                <p class="bd-hint mt-3">Belum tertaut — warga tidak bisa melihat laporan ini di Laporan Saya dan tidak menerima kabar terbaru. Tautkan ke akunnya memakai no. HP yang ia pakai untuk masuk.</p>
                <form method="POST" action="{{ route('admin.tickets.account.link', $ticket) }}" class="mt-3">
                    @csrf
                    <label class="bd-label" for="account_phone">No. HP akun warga</label>
                    <input type="tel" id="account_phone" name="account_phone" maxlength="20" required
                           class="bd-input {{ $errors->linkAccount->has('account_phone') ? 'is-invalid' : '' }}"
                           value="{{ old('account_phone', $ticket->user_phone) }}" placeholder="08xxxxxxxxxx">
                    @if ($errors->linkAccount->has('account_phone'))
                        <p class="bd-error">{{ $errors->linkAccount->first('account_phone') }}</p>
                    @endif
                    <button type="submit" class="bd-btn bd-btn-secondary bd-btn-block mt-3">Tautkan ke Akun</button>
                </form>
            @endif
        </section>

        {{-- Deadline --}}
        <section class="bd-card">
            <h2 class="bd-card-title">{{ $en ? 'SLA Deadline' : 'Batas Waktu Penyelesaian' }}</h2>
            <dl class="bd-fields mt-4">
                <div><dt>Status</dt><dd>@include('partials.sla-badge', ['ticket' => $ticket])</dd></div>
                <div><dt>Batas waktu</dt><dd>{{ $ticket->sla_deadline ? $fmt($ticket->sla_deadline) . ' WITA' : '—' }}</dd></div>
            </dl>

            @if ($slaLocked)
                <p class="bd-hint mt-3">Batas waktu tidak bisa diubah setelah laporan selesai atau ditutup.</p>
            @else
                <form method="POST" action="{{ route('admin.tickets.update-sla', $ticket) }}" class="mt-4 space-y-4 border-t border-line-soft pt-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="bd-label" for="sla_deadline">Batas Waktu Baru (WITA)</label>
                        <input type="datetime-local" id="sla_deadline" name="sla_deadline" required
                               class="bd-input @error('sla_deadline') is-invalid @enderror"
                               value="{{ old('sla_deadline', $ticket->sla_deadline?->copy()->setTimezone($wita)->format('Y-m-d\TH:i')) }}"
                               min="{{ now($wita)->format('Y-m-d\TH:i') }}">
                        @error('sla_deadline') <p class="bd-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="bd-label" for="sla_reason">Alasan Perubahan</label>
                        <input type="text" id="sla_reason" name="sla_reason" maxlength="255" required
                               class="bd-input @error('sla_reason') is-invalid @enderror"
                               value="{{ old('sla_reason') }}" placeholder="mis. Diperpanjang karena hari libur nasional">
                        @error('sla_reason') <p class="bd-error">{{ $message }}</p> @enderror
                    </div>
                    @if ($prediction && $prediction->status === 'pending')
                        <p class="bd-hint !mb-0">Menyetujui atau mengubah saran AI akan menghitung ulang batas waktu ini dari prioritasnya.</p>
                    @endif
                    <button type="submit" class="bd-btn bd-btn-secondary bd-btn-block">Ubah Batas Waktu</button>
                </form>
            @endif
        </section>
    </div>
</div>
@endsection
