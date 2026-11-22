@extends('layouts.staff')

@section('title', 'Laporan Saya')

@section('content')
@php
    $baseQuery = request()->except(['status', 'page']);
    $currentStatus = request('status');
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="bd-h1">Laporan Saya</h1>
        <p class="bd-subtitle">{{ auth()->user()->department }} — {{ $counts['all'] }} laporan ditugaskan</p>
    </div>
    <div class="flex items-center gap-2 rounded-full border border-line bg-surface px-4 py-2 text-[13px]">
        @include('partials.icon', ['name' => 'star', 'size' => 15, 'fill' => true, 'class' => 'text-amber-500'])
        @if ($rating['total'])
            <strong>{{ number_format($rating['avg'], 1, ',', '.') }}/5</strong> <span class="text-muted">penilaian Anda ({{ $rating['total'] }} penilaian)</span>
        @else
            <span class="text-muted">Belum ada penilaian untuk Anda</span>
        @endif
    </div>
</div>

@if (auth()->user()->role === 'kepala_desa')
    <div class="bd-alert bd-alert-warning mb-5">Hanya menampilkan laporan Darurat — laporan yang perlu perhatian Kepala Desa.</div>
@endif
@if (auth()->user()->department === 'Sekretaris Desa')
    <div class="bd-alert bd-alert-info mb-5">Termasuk laporan prioritas Tinggi dari bagian lain.</div>
@endif

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Status" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
        @foreach ([
            [null, 'Semua', 'all'],
            ['in_progress', 'Sedang ditangani', 'in_progress'],
            ['Ditangguhkan', 'Ditangguhkan', 'on_hold'],
            ['resolved', 'Selesai', 'resolved'],
        ] as [$value, $label, $countKey])
            <a href="{{ route('pic.tickets.index', $value ? array_merge($baseQuery, ['status' => $value]) : $baseQuery) }}"
               class="bd-pill" @if ($currentStatus === $value) aria-current="true" @endif>
                {{ $label }} <span class="bd-pill-count">{{ $counts[$countKey] }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('pic.tickets.index') }}">
        @if ($currentStatus)
            <input type="hidden" name="status" value="{{ $currentStatus }}">
        @endif
        <select name="sla_filter" class="bd-input !h-9 !w-auto text-[13px]" onchange="this.form.submit()" aria-label="Status batas waktu">
            <option value="">Semua batas waktu</option>
            <option value="overdue" @selected(request('sla_filter') === 'overdue')>Hanya yang terlambat</option>
            <option value="at_risk" @selected(request('sla_filter') === 'at_risk')>Hanya yang hampir terlambat</option>
        </select>
    </form>
</div>

<div class="bd-card overflow-hidden !p-0">
    @if ($tickets->isEmpty())
        <div class="px-6 py-14 text-center">
            @if (request('sla_filter'))
                <h3 class="font-bold">Tidak ada laporan yang cocok</h3>
                <p class="mt-1 text-sm text-muted">Tidak ada laporan yang {{ request('sla_filter') === 'overdue' ? 'terlambat' : 'hampir terlambat' }} — kerja bagus.</p>
            @else
                <h3 class="font-bold">Belum ada laporan</h3>
                <p class="mt-1 text-sm text-muted">Belum ada laporan untuk bagian Anda.</p>
            @endif
        </div>
    @else
        <table class="bd-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Judul</th>
                    <th>Prioritas</th>
                    <th>Status</th>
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
                    @endphp
                    <tr>
                        <td data-label="ID" class="font-mono text-xs font-semibold text-muted">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</td>
                        <td data-label="Judul">
                            <span class="font-semibold">{{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}</span>
                            @if ($ticket->escalated_to === 'kepala_desa')
                                <span class="bd-badge bd-tone-red ml-1">Diteruskan ke Kepala Desa</span>
                            @elseif ($ticket->escalated_to === 'sekretaris_desa')
                                <span class="bd-badge bd-tone-amber ml-1">Dipantau Sekdes</span>
                            @endif
                        </td>
                        <td data-label="Prioritas">
                            @if ($priority)
                                @include('partials.staff-badge', ['type' => 'priority', 'value' => $priority])
                            @else
                                <span class="text-faint">—</span>
                            @endif
                        </td>
                        <td data-label="Status">@include('partials.staff-badge', ['type' => 'status', 'value' => $ticket->status])</td>
                        <td data-label="Batas Waktu">@include('partials.sla-badge', ['ticket' => $ticket])</td>
                        <td data-label="Dikirim" class="whitespace-nowrap text-muted">{{ $ticket->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                        <td data-label="" class="text-right">
                            <a href="{{ route('pic.tickets.show', $ticket) }}" class="bd-btn bd-btn-secondary bd-btn-sm">Buka</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@include('partials.staff-pager', ['paginator' => $tickets])
@endsection
