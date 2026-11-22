@extends('layouts.staff')

@section('title', 'Laporan Masuk')

@section('content')
@php
    $en = $lang === 'en';
    $monthDelta = $lastMonthCount > 0
        ? (int) round(($thisMonthCount - $lastMonthCount) / $lastMonthCount * 100)
        : null;

    // Preserve the other filter params when switching tabs
    $baseQuery = request()->except(['status', 'page']);
    $currentStatus = request('status');

    $activeFilters = array_filter(\Illuminate\Support\Arr::except($filters, 'status'));
    // Display labels for the raw filter values in the summary line
    $priorityFilterLabels = ['darurat' => 'Darurat', 'tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'];
    $slaFilterLabels = ['overdue' => 'terlambat diselesaikan', 'at_risk' => 'hampir terlambat', 'on_track' => 'masih dalam waktu'];

    $kpi     = 'bd-card group flex items-start gap-4 !p-5 transition hover:border-gray-300 dark:hover:border-white/25 hover:shadow-[0_6px_20px_rgba(15,26,18,0.06)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
    $kpiWarn = '!border-amber-300 dark:!border-amber-400/40 !bg-amber-50/50 dark:!bg-amber-500/10';
    $kpiIcon = 'flex size-10 shrink-0 items-center justify-center rounded-xl';
@endphp

{{-- Result of "Perbarui Referensi Sari" (UAT G09). ONE message at the top,
     where the layout shows flashes: it starts as "sedang memperbarui" and
     turns into the result when the polled sync job finishes. (First version
     put it under the header, below a separate "dimulai" flash — the result
     was missed in UAT run 2.) --}}
@if ($syncJob = session('sync_job'))
    <div id="bd-sync-status" class="bd-alert bd-alert-info mb-5" role="status" aria-live="polite"
         data-url="{{ route('admin.sync.drive.status', ['job_id' => $syncJob]) }}">
        <span data-sync-text>Sedang memperbarui Referensi Sari dari Google Drive… hasilnya muncul di sini (biasanya kurang dari 1 menit).</span>
    </div>
    <script>
    (function () {
        const box = document.getElementById('bd-sync-status');
        const text = box.querySelector('[data-sync-text]');
        let tries = 0;
        const show = (message, tone) => {
            text.textContent = message;
            box.className = 'bd-alert mb-5 bd-alert-' + tone;
        };
        const poll = () => {
            fetch(box.dataset.url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(s => {
                    if (s.done) { show(s.message, s.ok ? 'success' : 'error'); return; }
                    // ~6 minutes, then stop asking
                    if (++tries < 90) setTimeout(poll, 4000);
                    else show('Pembaruan masih berjalan. Muat ulang halaman nanti untuk melihat Referensi Sari terbaru.', 'warning');
                })
                .catch(() => { if (++tries < 90) setTimeout(poll, 4000); });
        };
        setTimeout(poll, 2000);
    })();
    </script>
@endif

{{-- ── Page header ── --}}
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    {{-- First page after login → slim greeting (WITA time of day). The four
         cards below carry the numbers, so the greeting doesn't repeat them. --}}
    @php
        $now = now('Asia/Makassar')->locale('id');
        $greeting = $en
            ? ($now->hour < 12 ? 'Good morning' : ($now->hour < 18 ? 'Good afternoon' : 'Good evening'))
            : ($now->hour < 11 ? 'Selamat pagi' : ($now->hour < 15 ? 'Selamat siang' : ($now->hour < 18 ? 'Selamat sore' : 'Selamat malam')));
    @endphp
    <div>
        <p class="text-[13px] font-semibold text-brand">{{ $en ? 'Support Tickets' : 'Laporan Masuk' }}</p>
        <h1 class="bd-h1 mt-0.5">{{ $greeting }}, {{ strtok(auth()->user()->name, ' ') }}</h1>
        <p class="bd-subtitle">{{ $now->translatedFormat('l, j F Y') }} · {{ $statusCounts['all'] }} laporan total</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('admin.sync.drive') }}">
            @csrf
            <button type="submit" class="bd-btn bd-btn-secondary"
                    onclick="return confirm('Perbarui Referensi Sari dari Google Drive?')"
                    title="Referensi Sari: dokumen yang digunakan Sari untuk menjawab pertanyaan warga">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16M3 12a9 9 0 0 1 15.5-6.2L21 8M21 3v5h-5M3 21v-5h5"/></svg>
                Perbarui Referensi Sari
            </button>
        </form>
        <a href="{{ route('admin.tickets.create-walkin') }}" class="bd-btn bd-btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Buat Laporan Langsung
        </a>
    </div>
</div>

{{-- ── Queue KPIs: what needs action today (full analysis → Dasbor) ── --}}
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    <a href="{{ route('admin.tickets.index', ['status' => 'open']) }}" class="{{ $kpi }} {{ $statusCounts['open'] > 0 ? $kpiWarn : '' }}">
        <span class="{{ $kpiIcon }} bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        </span>
        <span class="min-w-0">
            <span class="block text-2xl leading-tight font-bold">{{ $statusCounts['open'] }}</span>
            <span class="block text-sm font-semibold">Menunggu ditinjau</span>
            <span class="mt-0.5 block text-xs text-muted">Perlu persetujuan saran AI</span>
        </span>
    </a>

    <a href="{{ route('admin.tickets.index', ['sla' => 'overdue']) }}" class="{{ $kpi }} {{ $slaMetrics['currently_overdue'] > 0 ? $kpiWarn : '' }}">
        <span class="{{ $kpiIcon }} bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6M12 2v3"/></svg>
        </span>
        <span class="min-w-0">
            <span class="block text-2xl leading-tight font-bold">{{ $slaMetrics['currently_overdue'] }}</span>
            <span class="block text-sm font-semibold">Terlambat diselesaikan</span>
            <span class="mt-0.5 block text-xs text-muted">{{ $slaMetrics['currently_at_risk'] }} hampir terlambat</span>
        </span>
    </a>

    <a href="{{ route('admin.tickets.index', ['status' => 'in_progress']) }}" class="{{ $kpi }}">
        <span class="{{ $kpiIcon }} bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>
        </span>
        <span class="min-w-0">
            <span class="block text-2xl leading-tight font-bold">{{ $statusCounts['in_progress'] }}</span>
            <span class="block text-sm font-semibold">Sedang ditangani</span>
            <span class="mt-0.5 block text-xs text-muted">{{ $statusCounts['on_hold'] }} ditangguhkan</span>
        </span>
    </a>

    <div class="bd-card flex items-start gap-4 !p-5">
        <span class="{{ $kpiIcon }} bg-sage text-brand">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h4"/></svg>
        </span>
        <span class="min-w-0">
            <span class="block text-2xl leading-tight font-bold">{{ $thisMonthCount }}</span>
            <span class="block text-sm font-semibold">Laporan bulan ini</span>
            <span class="mt-0.5 block text-xs text-muted">
                @if ($monthDelta === null)
                    Bulan lalu: {{ $lastMonthCount }}
                @else
                    <span class="inline-flex items-center gap-0.5">@include('partials.icon', ['name' => $monthDelta > 0 ? 'arrow-up' : ($monthDelta < 0 ? 'arrow-down' : 'minus'), 'size' => 12, 'stroke' => 2.4]){{ abs($monthDelta) }}%</span> dari bulan lalu ({{ $lastMonthCount }})
                @endif
            </span>
        </span>
    </div>
</div>

<div class="mt-3 mb-6 text-right">
    <a href="{{ route('admin.dashboard') }}" class="bd-link inline-flex items-center gap-1 text-[13px]">Lihat analitik lengkap @include('partials.icon', ['name' => 'chevron-right', 'size' => 14, 'stroke' => 2.4])</a>
</div>

{{-- ── Status tabs + export ── --}}
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Status" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
        @foreach ([
            [null, 'Semua', 'all'],
            ['open', 'Belum ditangani', 'open'],
            ['in_progress', 'Sedang ditangani', 'in_progress'],
            ['resolved', 'Selesai', 'resolved'],
        ] as [$value, $label, $countKey])
            <a href="{{ route('admin.tickets.index', $value ? array_merge($baseQuery, ['status' => $value]) : $baseQuery) }}"
               class="bd-pill" @if ($currentStatus === $value) aria-current="true" @endif>
                {{ $label }} <span class="bd-pill-count">{{ $statusCounts[$countKey] }}</span>
            </a>
        @endforeach
    </nav>
    <a href="{{ route('admin.tickets.export', array_filter($filters)) }}" class="bd-btn bd-btn-secondary bd-btn-sm">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
        Unduh CSV
    </a>
</div>

{{-- ── Search + filters (the status tab is carried as a hidden field) ── --}}
<form method="GET" action="{{ route('admin.tickets.index') }}" role="search" class="bd-card mb-4 !p-4">
    @if ($currentStatus)
        <input type="hidden" name="status" value="{{ $currentStatus }}">
    @endif
    <div class="flex gap-2">
        <input type="search" name="search" value="{{ $filters['search'] }}" class="bd-input"
               placeholder="Cari ID, nama, no. HP, email, judul…" aria-label="Cari laporan">
        <button type="submit" class="bd-btn bd-btn-primary">Cari</button>
    </div>
    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-5">
        <select name="priority" class="bd-input" onchange="this.form.submit()" aria-label="Prioritas">
            <option value="">Semua prioritas</option>
            @foreach ($priorityFilterLabels as $value => $label)
                <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="category" class="bd-input" onchange="this.form.submit()" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected($filters['category'] === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="sla" class="bd-input" onchange="this.form.submit()" aria-label="Status batas waktu">
            <option value="">Semua batas waktu</option>
            <option value="overdue"  @selected($filters['sla'] === 'overdue')>Terlambat diselesaikan</option>
            <option value="at_risk"  @selected($filters['sla'] === 'at_risk')>Hampir terlambat</option>
            <option value="on_track" @selected($filters['sla'] === 'on_track')>Masih dalam waktu</option>
        </select>
        <label class="flex items-center gap-2 text-xs font-semibold text-muted">
            <span class="w-12 shrink-0 lg:w-auto">Dari</span>
            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="bd-input"
                   max="{{ $filters['date_to'] ?: '' }}" onchange="this.form.submit()">
        </label>
        <label class="flex items-center gap-2 text-xs font-semibold text-muted">
            <span class="w-12 shrink-0 lg:w-auto">Sampai</span>
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="bd-input"
                   min="{{ $filters['date_from'] ?: '' }}" onchange="this.form.submit()">
        </label>
    </div>
</form>

@if ($activeFilters)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-sage px-4 py-2.5 text-[13px] text-brand">
        <span>
            {{ $tickets->total() }} laporan ditemukan
            @if ($filters['search']) · “{{ $filters['search'] }}”@endif
            @if ($filters['priority']) · Prioritas: {{ $priorityFilterLabels[$filters['priority']] ?? $filters['priority'] }}@endif
            @if ($filters['category']) · {{ $filters['category'] }}@endif
            @if ($filters['sla']) · Batas waktu: {{ $slaFilterLabels[$filters['sla']] ?? $filters['sla'] }}@endif
            @if ($filters['date_from'] || $filters['date_to'])
                · {{ $filters['date_from'] ?: '…' }} @include('partials.icon', ['name' => 'arrow-right', 'size' => 14, 'class' => 'inline -mt-0.5']) {{ $filters['date_to'] ?: '…' }}
            @endif
        </span>
        <a href="{{ route('admin.tickets.index', array_filter(['status' => $currentStatus])) }}" class="bd-link">Hapus filter</a>
    </div>
@endif

{{-- ── Tickets ── --}}
<div class="bd-card overflow-hidden !p-0">
    @if ($tickets->isEmpty())
        <div class="px-6 py-14 text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-sage text-brand">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
            </div>
            @if (array_filter($filters))
                <h3 class="mt-4 font-bold">Tidak ada laporan yang cocok</h3>
                <p class="mt-1 text-sm text-muted">Coba kata kunci lain atau <a href="{{ route('admin.tickets.index') }}" class="bd-link">hapus semua filter</a>.</p>
            @else
                <h3 class="mt-4 font-bold">Belum ada laporan</h3>
                <p class="mt-1 text-sm text-muted">Laporan warga akan muncul di sini.</p>
            @endif
        </div>
    @else
        <table class="bd-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Prioritas</th>
                    <th>Saran AI</th>
                    <th>Batas Waktu</th>
                    <th>Dikirim</th>
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tickets as $ticket)
                    @php
                        $prediction = $ticket->mlPrediction;
                        $priority = $prediction?->admin_priority ?? $prediction?->predicted_priority;
                        $category = $prediction?->admin_category ?? $prediction?->predicted_category;
                    @endphp
                    <tr>
                        <td data-label="ID" class="font-mono text-xs font-semibold text-muted">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</td>
                        <td data-label="Judul" class="max-w-xs font-semibold">{{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}</td>
                        <td data-label="Kategori" class="{{ $category ? 'text-muted' : 'text-faint' }}">{{ $category ?? 'Menunggu' }}</td>
                        <td data-label="Prioritas">
                            @if ($priority)
                                @include('partials.staff-badge', ['type' => 'priority', 'value' => $priority])
                            @else
                                <span class="text-faint">—</span>
                            @endif
                        </td>
                        <td data-label="Saran AI">@include('partials.staff-badge', ['type' => 'ml', 'value' => $prediction->status ?? 'pending'])</td>
                        <td data-label="Batas Waktu">@include('partials.sla-badge', ['ticket' => $ticket])</td>
                        <td data-label="Dikirim" class="whitespace-nowrap text-muted">{{ $ticket->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                        <td data-label="" class="text-right">
                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="bd-btn bd-btn-secondary bd-btn-sm">Tinjau</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@include('partials.staff-pager', ['paginator' => $tickets])
@endsection
