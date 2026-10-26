{{-- Villager notifications (Tailwind, layouts/villager). Staff keep
     notifications/index (admin/PIC sidebar, fixed language). --}}
@extends('layouts.villager')

@section('title', 'Notifikasi')

@php
    $hideBell  = true; // already on the notifications page
    $focus     = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
    $hasUnread = $notifications->contains(fn ($n) => ! $n->is_read);
    $locale    = app()->getLocale();

    // Villagers get ticket.received (approved) and ticket.resolved
    $icons = [
        'ticket.received' => ['bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300', '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>'],
        'ticket.resolved' => ['bg-[#E8F0EA] text-[#1A4731] dark:bg-[#1E3428] dark:text-[#8FD3AC]', '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>'],
    ];
    $defaultIcon = ['bg-gray-100 text-[#4A5E50] dark:bg-white/5 dark:text-[#9AAEA1]', '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>'];
    $pageLink = 'inline-flex h-9 items-center rounded-full border border-gray-300 dark:border-white/20 px-4 text-sm font-medium transition-colors hover:bg-white dark:hover:bg-white/5';
@endphp

@section('content')
    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-[#1A4731]/15 dark:border-[#8FD3AC]/20 bg-[#E8F0EA] dark:bg-[#1E3428] px-4 py-3 text-sm text-[#1A4731] dark:text-[#8FD3AC]">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <x-t tag="h1" class="text-2xl font-bold tracking-[-0.02em] sm:text-[28px]" en="Notifications" id="Notifikasi" />
            <p class="mt-1.5 text-sm text-[#4A5E50] dark:text-[#9AAEA1]">
                {{ $notifications->total() }} <x-t en="notifications" id="notifikasi" />
            </p>
        </div>
        @if ($hasUnread)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-full px-3 text-sm font-medium text-[#1A4731] dark:text-[#8FD3AC] transition-colors hover:bg-[#E8F0EA] dark:hover:bg-[#1E3428] {{ $focus }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 7l-8.5 8.5L6 12M22 7l-8.5 8.5-1-1"/></svg>
                    <x-t en="Mark all read" id="Tandai semua dibaca" />
                </button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <div class="mt-8 flex flex-col items-center rounded-2xl border border-dashed border-gray-300 dark:border-white/15 px-6 py-14 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-[#E8F0EA] dark:bg-[#1E3428] text-[#1A4731] dark:text-[#8FD3AC]">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $defaultIcon[1] !!}</svg>
            </span>
            <x-t tag="h2" class="mt-4 text-base font-bold" en="No notifications yet" id="Belum ada notifikasi" />
            <x-t tag="p" class="mt-1 max-w-sm text-sm text-[#4A5E50] dark:text-[#9AAEA1]"
                 en="Updates about your reports will appear here." id="Kabar terbaru tentang laporan Anda akan muncul di sini." />
        </div>
    @else
        <ul class="mt-6 divide-y divide-gray-100 dark:divide-white/5 overflow-hidden rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] shadow-[0_1px_2px_rgba(15,26,18,0.04)]">
            @foreach ($notifications as $notif)
                @php [$tone, $path] = $icons[$notif->type] ?? $defaultIcon; @endphp
                <li>
                    {{-- POST marks it read, then redirects to its link --}}
                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full gap-3.5 px-4 py-4 text-left transition-colors hover:bg-gray-50 dark:hover:bg-white/[0.03] sm:px-5 {{ $notif->is_read ? '' : 'bg-[#E8F0EA]/45 dark:bg-[#1E3428]/40' }} {{ $focus }} focus-visible:-outline-offset-2">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $tone }}">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $path !!}</svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm {{ $notif->is_read ? 'font-medium' : 'font-bold' }}">{{ $notif->display_title }}</span>
                                <span class="mt-0.5 block text-[13px] leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]">{{ $notif->message }}</span>
                                <span class="mt-1 block text-xs text-gray-400 dark:text-[#6F8277]" title="{{ $notif->created_at->setTimezone('Asia/Makassar')->format('d M Y H:i') }} WITA">
                                    {{ $notif->created_at->locale($locale)->diffForHumans() }}
                                </span>
                            </span>
                            @unless ($notif->is_read)
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-[#1A4731] dark:bg-[#8FD3AC]" aria-label="Unread"></span>
                            @endunless
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>

        @if ($notifications->hasPages())
            <nav class="mt-5 flex items-center justify-between text-sm" aria-label="Pagination">
                @if ($notifications->onFirstPage())
                    <span class="{{ $pageLink }} pointer-events-none opacity-40">‹ <x-t en="Previous" id="Sebelumnya" /></span>
                @else
                    <a href="{{ $notifications->previousPageUrl() }}" class="{{ $pageLink }} {{ $focus }}">‹ <x-t en="Previous" id="Sebelumnya" /></a>
                @endif
                <span class="text-[#4A5E50] dark:text-[#9AAEA1]">{{ $notifications->currentPage() }} / {{ $notifications->lastPage() }}</span>
                @if ($notifications->hasMorePages())
                    <a href="{{ $notifications->nextPageUrl() }}" class="{{ $pageLink }} {{ $focus }}"><x-t en="Next" id="Berikutnya" /> ›</a>
                @else
                    <span class="{{ $pageLink }} pointer-events-none opacity-40"><x-t en="Next" id="Berikutnya" /> ›</span>
                @endif
            </nav>
        @endif
    @endif
@endsection
