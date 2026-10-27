{{-- Staff notifications (admin / PIC / Kepala Desa) on layouts/staff.
     Villagers get notifications/villager (NotificationController::index). --}}
@extends('layouts.staff', ['width' => 'max-w-3xl'])

@section('title', 'Notifikasi')

@section('content')
@php
    $hasUnread = $notifications->contains(fn ($n) => ! $n->is_read);
    // Icon + tint per notification type (instead of Notification::ICONS emoji)
    $typeIcons = [
        'ticket.new'       => ['clipboard', 'bg-sage text-brand'],
        'ticket.escalated' => ['alert-triangle', 'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400'],
        'ticket.assigned'  => ['check-circle', 'bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300'],
        'ticket.resolved'  => ['check-circle', 'bg-sage text-brand'],
        'ticket.received'  => ['inbox', 'bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300'],
        'sla.at_risk'      => ['clock', 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300'],
        'sla.overdue'      => ['alert-octagon', 'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400'],
        'ml.retrain'       => ['cpu', 'bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300'],
    ];
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="bd-h1">{{ $lang === 'en' ? 'Notifications' : 'Notifikasi' }}</h1>
        <p class="bd-subtitle">{{ $notifications->total() }} notifikasi</p>
    </div>
    @if ($hasUnread)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="bd-btn bd-btn-secondary bd-btn-sm">Tandai Semua Dibaca</button>
        </form>
    @endif
</div>

<div class="">
    @if ($notifications->isEmpty())
        <div class="bd-card px-6 py-14 text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-sage text-brand">
                @include('partials.icon', ['name' => 'bell', 'size' => 22, 'stroke' => 1.9])
            </div>
            <h3 class="mt-4 font-bold">Belum ada notifikasi</h3>
            <p class="mt-1 text-sm text-muted">Kabar tentang laporan, batas waktu, dan AI akan muncul di sini.</p>
        </div>
    @else
        <ul class="bd-card divide-y divide-line-soft overflow-hidden !p-0">
            @foreach ($notifications as $notif)
                @php $urgent = in_array($notif->priority, ['urgent', 'high'], true); @endphp
                <li>
                    {{-- POST marks it read, then redirects to its link --}}
                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full cursor-pointer items-start gap-3.5 px-5 py-4 text-left transition-colors hover:bg-page focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#2A6B4B] {{ $notif->is_read ? '' : 'bg-sage/40' }} {{ $urgent ? 'border-l-4 border-l-red-400' : '' }}">
                            @php [$iconName, $iconTone] = $typeIcons[$notif->type] ?? ['bell', 'bg-hover text-muted']; @endphp
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $iconTone }}">
                                @include('partials.icon', ['name' => $iconName, 'size' => 17])
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm {{ $notif->is_read ? 'font-semibold' : 'font-bold' }}">{{ $notif->display_title }}</span>
                                <span class="mt-0.5 block text-[13px] leading-relaxed break-words text-muted">{{ $notif->message }}</span>
                                <span class="mt-1 block text-xs text-faint" title="{{ $notif->created_at->copy()->setTimezone('Asia/Makassar')->format('d M Y H:i') }} WITA">
                                    {{ $notif->created_at->locale('id')->diffForHumans() }}
                                </span>
                            </span>
                            @unless ($notif->is_read)
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-[#1A4731]" aria-label="Belum dibaca"></span>
                            @endunless
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>

        @include('partials.staff-pager', ['paginator' => $notifications])
    @endif
</div>
@endsection
