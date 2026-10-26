@extends('layouts.villager')

@section('title', 'Laporan Saya')

@php
    $focus  = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
    $active = $tickets->whereIn('status', ['open', 'in_progress', 'Ditangguhkan'])->count();
@endphp

@section('content')
    {{-- Heading --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <x-t tag="h1" class="text-2xl font-bold tracking-[-0.02em] sm:text-[28px]" en="My Reports" id="Laporan Saya" />
            <p class="mt-1.5 text-sm text-[#4A5E50] dark:text-[#9AAEA1]">
                @if ($tickets->isEmpty())
                    <x-t en="Reports you send to the village office appear here." id="Laporan yang Anda kirim ke kantor desa muncul di sini." />
                @else
                    <x-t :en="$tickets->count() . ' report(s) · ' . $active . ' still open'"
                         :id="$tickets->count() . ' laporan · ' . $active . ' masih berjalan'" />
                @endif
            </p>
        </div>
        <a href="{{ route('ticket.create') }}"
           class="inline-flex h-10 items-center gap-1.5 rounded-full bg-[#1A4731] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#2A6B4B] {{ $focus }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <x-t en="New report" id="Laporan baru" />
        </a>
    </div>

    @if ($tickets->isEmpty())
        {{-- Empty state --}}
        <div class="mt-8 flex flex-col items-center rounded-2xl border border-dashed border-gray-300 dark:border-white/15 px-6 py-14 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-[#E8F0EA] dark:bg-[#1E3428] text-[#1A4731] dark:text-[#8FD3AC]">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
            </span>
            <x-t tag="h2" class="mt-4 text-base font-bold" en="No reports yet" id="Belum ada laporan" />
            <x-t tag="p" class="mt-1 max-w-sm text-sm text-[#4A5E50] dark:text-[#9AAEA1]"
                 en="Have a problem in the village? Ask Sari first, or send a report straight to the office."
                 id="Ada masalah di desa? Tanya Sari dulu, atau langsung kirim laporan ke kantor desa." />
            <a href="{{ route('chat.index') }}" class="mt-5 inline-flex h-10 items-center rounded-full border border-gray-300 dark:border-white/20 px-4 text-sm font-semibold text-[#1A4731] dark:text-[#8FD3AC] transition-colors hover:bg-white dark:hover:bg-white/5 {{ $focus }}">
                <x-t en="Ask Sari" id="Tanya Sari" />
            </a>
        </div>
    @else
        <ul class="mt-6 space-y-3">
            @foreach ($tickets as $ticket)
                <li>
                    <a href="{{ route('my.reports.show', $ticket) }}"
                       class="group flex items-center gap-4 rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] p-4 shadow-[0_1px_2px_rgba(15,26,18,0.04)] transition hover:border-[#1A4731]/30 hover:shadow-[0_6px_20px_rgba(15,26,18,0.07)] dark:hover:border-[#8FD3AC]/30 sm:p-5 {{ $focus }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs text-gray-400 dark:text-[#6F8277]">
                                    <span class="font-mono font-medium">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
                                    · {{ $ticket->created_at->setTimezone('Asia/Makassar')->format('d M Y') }}
                                </p>
                                @include('partials.report-status', ['status' => $ticket->status])
                            </div>
                            <p class="mt-1.5 line-clamp-2 text-[15px] font-semibold">{{ $ticket->subject }}</p>

                            @if ($ticket->rated_at)
                                <p class="mt-2 text-sm text-amber-500" aria-label="Rated {{ $ticket->rating }} out of 5">
                                    {{ str_repeat('★', $ticket->rating) }}<span class="text-gray-300 dark:text-white/15">{{ str_repeat('★', 5 - $ticket->rating) }}</span>
                                </p>
                            @elseif ($ticket->canBeRated())
                                <span class="mt-2.5 inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:text-amber-300">
                                    ★ <x-t en="Rate this" id="Beri penilaian" />
                                </span>
                            @endif
                        </div>
                        <svg class="shrink-0 text-gray-300 dark:text-white/20 transition-transform group-hover:translate-x-0.5 group-hover:text-[#1A4731] dark:group-hover:text-[#8FD3AC]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
