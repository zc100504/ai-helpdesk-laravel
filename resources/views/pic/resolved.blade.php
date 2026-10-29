@extends('layouts.staff')

@section('title', 'Tiket Diselesaikan Saya')

@section('content')
@php $rateMax = max($rating['dist'] ?: [0]); @endphp

{{-- Tickets this PIC resolved personally (resolved_by) + their own rating --}}
<div class="mb-6">
    <h1 class="bd-h1">{{ $lang === 'en' ? 'My Resolved Tickets' : 'Tiket Diselesaikan Saya' }}</h1>
    <p class="bd-subtitle">{{ $tickets->total() }} laporan yang Anda selesaikan</p>
</div>

<div class="bd-card mb-4 grid gap-5 sm:grid-cols-[180px_1fr]">
    <div>
        <div class="text-[13px] font-semibold text-muted">Penilaian Anda</div>
        <div class="mt-1 flex items-baseline gap-1">
            <span class="text-2xl font-bold">{{ $rating['avg'] !== null ? number_format($rating['avg'], 1, ',', '.') : '—' }}</span>
            <span class="text-sm text-muted">/5</span>
        </div>
        <div class="mt-0.5 text-xs text-faint">{{ $rating['total'] }} penilaian diterima</div>
    </div>
    @if ($rating['total'] === 0)
        <p class="self-center text-xs text-faint">Belum ada warga yang menilai laporan yang Anda selesaikan.</p>
    @else
        <ol class="space-y-1.5" aria-label="Sebaran bintang">
            @foreach ($rating['dist'] as $stars => $count)
                <li class="grid grid-cols-[34px_1fr] items-center text-[13px]">
                    <span class="inline-flex items-center gap-0.5 text-muted">{{ $stars }} @include('partials.icon', ['name' => 'star', 'size' => 12, 'fill' => true, 'class' => 'text-amber-500'])</span>
                    <span class="flex items-center gap-2">
                        <span class="viz-bar block h-2.5 min-w-0.5 rounded-r bg-[var(--viz-series)]" style="--i: {{ $loop->index }}; width: calc((100% - 28px) * {{ $rateMax ? $count / $rateMax : 0 }})"></span>
                        <span class="font-bold tabular-nums">{{ $count }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</div>

<div class="bd-card overflow-hidden !p-0">
    @if ($tickets->isEmpty())
        <div class="px-6 py-14 text-center">
            <h3 class="font-bold">Belum ada tiket diselesaikan</h3>
            <p class="mt-1 text-sm text-muted">Laporan yang Anda tandai selesai akan muncul di sini.</p>
        </div>
    @else
        <table class="bd-table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Warga</th>
                    <th>Diselesaikan</th>
                    <th>Penilaian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tickets as $ticket)
                    <tr>
                        <td data-label="Judul">
                            <a href="{{ route('pic.tickets.show', $ticket->id) }}" class="font-semibold hover:underline">{{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}</a>
                        </td>
                        <td data-label="Warga">{{ $ticket->user_name ?: '—' }}</td>
                        <td data-label="Diselesaikan" class="whitespace-nowrap text-muted">{{ $ticket->resolved_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}</td>
                        <td data-label="Penilaian">
                            @if ($ticket->rating)
                                <span class="inline-flex items-center gap-1 font-semibold">
                                    @include('partials.icon', ['name' => 'star', 'size' => 13, 'fill' => true, 'class' => 'text-amber-500'])
                                    {{ $ticket->rating }}/5
                                </span>
                            @else
                                <span class="text-faint">–</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@include('partials.staff-pager', ['paginator' => $tickets])
@endsection
