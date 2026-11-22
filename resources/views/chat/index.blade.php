<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    {{-- Tailwind page (like home/login): layouts/head is NOT included — its
         design-system.css reset would override Tailwind's spacing utilities.
         The language bits it provides are repeated below. --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat dengan Sari | Bantu Desa</title>
    <meta name="theme-color" content="#1A4731">
    @include('partials.theme-init')
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-locale" content="{{ app()->getLocale() }}">
    <style>
        html.lang-pending body { visibility: hidden; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        /* Sari "thinking" (Claude-style): the mark's three arms (bubble, ticket,
           people) retract into the hex core one after another while the core
           pulses. Children of bantu-mark's svg, in order: 1-3 core, 4-9 bubble
           arm, 10-13 ticket arm, 14-17 people arm. Origin = core centre (26,22). */
        .bd-thinking svg > * { transform-box: view-box; transform-origin: 26px 22px; animation: bd-arm 1.5s ease-in-out infinite; }
        .bd-thinking svg > :nth-child(-n+3) { animation-name: bd-core; }
        .bd-thinking svg > :nth-child(n+10):nth-child(-n+13) { animation-delay: .25s; }
        .bd-thinking svg > :nth-child(n+14) { animation-delay: .5s; }
        @keyframes bd-arm { 0%, 100% { transform: scale(1); opacity: 1; } 50% { transform: scale(.5); opacity: .35; } }
        @keyframes bd-core { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.18); } }
        @keyframes bd-sway { 0%, 100% { transform: rotate(-8deg); } 50% { transform: rotate(8deg); } }
        @keyframes bd-in-left { from { opacity: 0; transform: translate(-8px, 6px); } to { opacity: 1; transform: none; } }
        @keyframes bd-in-right { from { opacity: 0; transform: translate(8px, 6px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) { .bd-anim, .bd-thinking svg > * { animation: none !important; } }
    </style>
    <script>
        document.documentElement.classList.add('lang-pending');
        setTimeout(function () { document.documentElement.classList.remove('lang-pending'); }, 1500);
    </script>
    <script src="{{ asset('js/lang.js') }}" defer></script>
    <script src="{{ asset('js/lang-sync.js') }}" defer></script>
</head>

@php
    $locale = app()->getLocale();
    $user   = auth()->user();

    // Sari's avatar in the header = the Bantu Desa mark. Marks use
    // currentColor (wrapper sets the green, lighter in dark mode) and
    // --bd-cut (= page background, app.css) for the punched-out details.
    $mark       = ['color' => 'currentColor', 'cut' => 'var(--bd-cut)'];
    $sariAvatar = view('partials.bantu-mark', ['size' => 28] + $mark)->render();

    // Sari's replies sit on the page background — no bubble (Claude/Gemini style)
    $sariText = 'min-w-0 text-[15px] leading-relaxed text-[#0F1A12] dark:text-[#E6ECE8] [&_p+p]:mt-3';
    $userBubble = 'max-w-[70%] rounded-2xl bg-[#1A4731] px-4 py-2.5 text-[15px] leading-relaxed whitespace-pre-line text-white';

    // EN/ID sliding pill — same component as home/login
    $pill     = 'group/lang relative grid grid-cols-2 rounded-full border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 p-0.5';
    $pillKnob = 'pointer-events-none absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-full bg-[#1A4731] transition-all duration-200 group-has-[.lang-id.active]/lang:translate-x-full';
    $pillBtn  = "relative z-10 rounded-full px-2.5 py-0.5 text-xs font-medium text-[#4A5E50] dark:text-[#9AAEA1] transition-all duration-200 before:absolute before:inset-x-0 before:-inset-y-3 before:content-[''] hover:text-[#1A4731] dark:hover:text-[#8FD3AC] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B] [&.active]:text-white [&.active]:hover:text-white";
    $focus    = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';

    // Sidebar: labels hide on the collapsed desktop rail, leaving icons
    $railHide = 'md:group-data-[sidebar=closed]/app:hidden';
    // Name label beside a rail icon on hover (closed rail only — not the
    // peek overlay). The item needs `relative group/tip`.
    $railTip  = 'pointer-events-none absolute left-full top-1/2 z-50 ml-2.5 hidden -translate-y-1/2 whitespace-nowrap rounded-lg bg-[#0F1A12] px-2.5 py-1.5 text-xs font-medium text-white shadow-lg dark:bg-[#E6ECE8] dark:text-[#0F1512] md:group-data-[sidebar=closed]/app:group-hover/tip:block md:group-data-[sidebar=closed]/app:group-focus-visible/tip:block';
    $navItem  = 'flex h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium text-[#0F1A12]/80 dark:text-[#E6ECE8]/80 transition-colors hover:bg-gray-100 dark:hover:bg-white/5 hover:text-[#1A4731] dark:hover:text-[#8FD3AC] md:group-data-[sidebar=closed]/app:justify-center md:group-data-[sidebar=closed]/app:px-0';
    $menuItem = 'flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] text-[#0F1A12] dark:text-[#E6ECE8] transition-colors hover:bg-gray-100 dark:hover:bg-white/5';

    $groups = [
        'today' => ['Today', 'Hari Ini'],
        'week'  => ['Last 7 days', '7 Hari Lalu'],
        'older' => ['Older', 'Lebih Lama'],
    ];
    $hasHistory = collect($history)->flatten(1)->isNotEmpty();

    // Ticket suggestion banner (server-rendered history + JS-revealed copy).
    // data-en/data-id let lang.js switch it like <x-t>.
    $bt = fn ($en, $id) => '<span data-en="' . e($en) . '" data-id="' . e($id) . '">' . e($locale === 'en' ? $en : $id) . '</span>';
    $btnClass = 'mt-2.5 inline-flex rounded-full bg-[#1A4731] px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[#2A6B4B]';
    // DEF-1: a chat that already became a report links to it (one chat = one report)
    $sentNo = $chatTicket ? '#' . str_pad($chatTicket->id, 3, '0', STR_PAD_LEFT) : null;
    $ticketBanner = '<div class="flex gap-3 rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4">'
        . '<div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300">'
        . '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg></div>'
        . '<div class="min-w-0">'
        . ($chatTicket
            ? '<p class="text-sm font-semibold text-amber-900 dark:text-amber-200">' . $bt("Report {$sentNo} sent", "Laporan {$sentNo} sudah dikirim") . '</p>'
              . '<p class="mt-0.5 text-[13px] text-amber-800 dark:text-amber-200/80">' . $bt('This chat was sent to the village office. Follow its progress in My Reports.', 'Chat ini sudah dikirim ke kantor desa. Pantau perkembangannya di Laporan Saya.') . '</p>'
              . '<a href="' . route('my.reports.show', $chatTicket) . '" class="' . $btnClass . '">' . $bt('View report', 'Lihat Laporan') . '</a>'
            : '<p class="text-sm font-semibold text-amber-900 dark:text-amber-200">' . $bt('Follow up with a report', 'Tindak lanjut laporan') . '</p>'
              . '<p class="mt-0.5 text-[13px] text-amber-800 dark:text-amber-200/80">' . $bt('We can help resolve this. Send an official report to the village office.', 'Kami bisa bantu menyelesaikannya. Kirim laporan resmi ke kantor desa.') . '</p>'
              // Guests: the form needs an account — auth middleware sends them to
              // /login and back here; this chat moves to their account on sign-in
              . '<a href="' . route('ticket.create', ['chat' => $conversationId]) . '" class="' . $btnClass . '">'
              . ($user ? $bt('Send report', 'Kirim Laporan') : $bt('Log in to send report', 'Masuk untuk Kirim Laporan')) . '</a>'
              . ($user ? '' : '<p class="mt-1.5 text-[11px] text-amber-800/80 dark:text-amber-200/60">' . $bt('No account yet? You can register — this chat comes with you.', 'Belum punya akun? Anda bisa daftar — percakapan ini ikut tersimpan.') . '</p>'))
        . '</div></div>';
@endphp

{{-- data-sidebar drives open/closed: desktop default open, mobile default
     closed (set by the script before paint). Desktop collapses to an icon
     rail; mobile slides over the chat with a backdrop. --}}
<body class="h-dvh overflow-hidden bg-[#F7F5F0] dark:bg-[#0F1512] text-[#0F1A12] dark:text-[#E6ECE8] antialiased">
<div id="bd-app" data-sidebar="open" class="group/app flex h-full">

    {{-- Mobile backdrop (tap to close) --}}
    <div id="bd-backdrop" class="fixed inset-0 z-30 hidden bg-black/30 dark:bg-black/60 md:hidden group-data-[sidebar=open]/app:block group-data-[sidebar=open]/app:md:hidden"></div>

    {{-- ── Sidebar ── --}}
    {{-- Desktop: this wrapper holds the sidebar's place in the layout (rail
         width while closed or peeking), so the peek overlay — the full
         sidebar shown while hovering the rail toggle — floats over the chat
         instead of pushing it. Mobile: the aside is fixed, wrapper is empty. --}}
    <div class="md:relative md:w-72 md:shrink-0 md:transition-[width] md:duration-200 md:group-data-[sidebar=closed]/app:w-16 md:group-data-[sidebar=peek]/app:w-16">
    <aside id="bd-sidebar"
           class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] transition-[transform,width,box-shadow] duration-200 group-data-[sidebar=open]/app:translate-x-0 md:absolute md:translate-x-0 md:group-data-[sidebar=closed]/app:w-16 md:group-data-[sidebar=peek]/app:shadow-[8px_0_32px_rgba(15,26,18,0.14)]">

        {{-- Top: logo + toggle. While peeking the toggle stays at the left
             (where it sits on the rail) so it doesn't jump from under the cursor --}}
        <div class="flex h-14 shrink-0 items-center justify-between gap-2 px-3 md:group-data-[sidebar=peek]/app:flex-row-reverse md:group-data-[sidebar=peek]/app:justify-end">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center rounded-lg px-1.5 md:group-data-[sidebar=closed]/app:hidden {{ $focus }}">
                <span class="truncate text-sm font-semibold text-[#1A4731] dark:text-[#8FD3AC]">Bantu Desa</span>
            </a>
            <button type="button" data-sidebar-toggle aria-controls="bd-sidebar" aria-label="Tutup/buka riwayat"
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg text-[#4A5E50] dark:text-[#9AAEA1] transition-colors hover:bg-gray-100 dark:hover:bg-white/5 hover:text-[#1A4731] dark:hover:text-[#8FD3AC] {{ $focus }}">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/></svg>
            </button>
        </div>

        {{-- New chat + My Reports (icon-only on the collapsed desktop rail) --}}
        <div class="shrink-0 space-y-1 px-3 pb-2">
            <a href="{{ route('chat.reset') }}" aria-label="Chat Baru"
               class="group/new group/tip relative flex h-10 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-[#1A4731] transition-colors hover:bg-[#E8F0EA] md:group-data-[sidebar=closed]/app:justify-center md:group-data-[sidebar=closed]/app:px-0 dark:text-[#8FD3AC] dark:hover:bg-[#1E3428] {{ $focus }}">
                {{-- Same row layout as Laporan Saya; the filled green circle marks it as the main action --}}
                <span class="-ml-0.5 flex size-[22px] shrink-0 items-center justify-center rounded-full bg-[#1A4731] text-white shadow-[0_2px_6px_rgba(26,71,49,0.35)] transition-transform group-hover/new:scale-110 dark:bg-[#8FD3AC] dark:text-[#0F1512]">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <x-t class="{{ $railHide }}" en="New Chat" id="Chat Baru" />
                <x-t class="{{ $railTip }}" en="New Chat" id="Chat Baru" aria-hidden="true" />
            </a>
            {{-- Guests see it too — my-reports sends them to log in --}}
            @if (! $user || $user->role === 'villager')
                <a href="{{ route('my.reports') }}" aria-label="Laporan Saya" class="group/tip relative {{ $navItem }} {{ $focus }}">
                    <svg class="shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                    <x-t class="{{ $railHide }}" en="My Reports" id="Laporan Saya" />
                    <x-t class="{{ $railTip }}" en="My Reports" id="Laporan Saya" aria-hidden="true" />
                </a>
            @endif
            {{-- Way back to the landing page (UAT OBS-2: on a phone it was only the logo) --}}
            <a href="{{ route('home') }}" aria-label="Beranda" data-nav="home" class="group/tip relative {{ $navItem }} {{ $focus }}">
                <svg class="shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>
                <x-t class="{{ $railHide }}" en="Home" id="Beranda" />
                <x-t class="{{ $railTip }}" en="Home" id="Beranda" aria-hidden="true" />
            </a>
        </div>

        {{-- History --}}
        <nav aria-label="Riwayat chat" class="min-h-0 flex-1 overflow-y-auto border-t border-gray-100 dark:border-white/5 px-3 pb-3 {{ $railHide }}">
            @if ($hasHistory)
                @foreach ($groups as $key => [$en, $id])
                    @continue(empty($history[$key]))
                    <x-t tag="p" class="mt-4 mb-1.5 px-2 text-[11px] font-semibold tracking-wide text-gray-400 dark:text-[#6F8277] uppercase" :en="$en" :id="$id" />
                    <ul data-group="{{ $key }}" class="space-y-0.5">
                        @foreach ($history[$key] as $item)
                            <li>
                                <a href="{{ route('chat.open', $item['id']) }}" @if ($item['active']) aria-current="page" @endif
                                   class="block truncate rounded-lg px-2 py-2 text-[13px] transition-colors {{ $item['active'] ? 'bg-[#E8F0EA] dark:bg-[#1E3428] font-medium text-[#1A4731] dark:text-[#8FD3AC]' : 'text-gray-600 dark:text-[#B8C6BD] hover:bg-gray-100 dark:hover:bg-white/5' }} {{ $focus }}">{{ $item['title'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            @else
                <x-t tag="p" data-history-empty class="mt-4 px-2 text-xs leading-relaxed text-gray-400 dark:text-[#6F8277]"
                     en="Your chats in this browser will appear here."
                     id="Riwayat chat di browser ini akan muncul di sini." />
            @endif
        </nav>

        {{-- Account --}}
        {{-- mt-auto keeps it at the bottom when the history is hidden (rail) --}}
        <div class="relative mt-auto shrink-0 border-t border-gray-100 dark:border-white/5 p-2">
            @auth
                {{-- Account menu (Claude/ChatGPT style): opens upward from the
                     account button; outside click / Escape closes it --}}
                <div id="bd-account-menu" hidden
                     class="absolute bottom-full left-2 z-50 mb-1.5 w-[calc(100%-1rem)] min-w-60 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[#161E1A] p-1.5 shadow-[0_12px_32px_rgba(15,26,18,0.14)]">
                    <div class="border-b border-gray-100 dark:border-white/5 px-2.5 pt-1.5 pb-2.5">
                        <p class="truncate text-[13px] font-semibold">{{ $user->name }}</p>
                        <p class="truncate text-xs text-gray-400 dark:text-[#6F8277]">{{ $user->phone ?? $user->email }}</p>
                    </div>
                    <div class="py-1">
                        @if ($user->role === 'villager')
                            <a href="{{ route('profile.edit') }}" class="{{ $menuItem }} {{ $focus }}">
                                <svg class="shrink-0 text-[#4A5E50] dark:text-[#9AAEA1]" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                <x-t en="Profile" id="Profil" />
                            </a>
                            <a href="{{ route('settings.edit') }}" class="{{ $menuItem }} {{ $focus }}">
                                <svg class="shrink-0 text-[#4A5E50] dark:text-[#9AAEA1]" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                <x-t en="Settings" id="Pengaturan" />
                            </a>
                        @endif
                        <a href="{{ route('notifications.index') }}" class="{{ $menuItem }} {{ $focus }}">
                            <svg class="shrink-0 text-[#4A5E50] dark:text-[#9AAEA1]" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                            <x-t en="Notifications" id="Notifikasi" />
                        </a>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100 dark:border-white/5 pt-1">
                        @csrf
                        <button type="submit" class="{{ $menuItem }} w-full hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400 {{ $focus }}">
                            <svg class="shrink-0" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                            <x-t en="Log Out" id="Keluar" />
                        </button>
                    </form>
                </div>

                <button type="button" id="bd-account-btn" aria-expanded="false" aria-controls="bd-account-menu" aria-label="{{ $user->name }}"
                        class="group/tip relative flex w-full items-center gap-2.5 rounded-xl p-1.5 text-left transition-colors hover:bg-gray-100 dark:hover:bg-white/5 aria-expanded:bg-gray-100 dark:aria-expanded:bg-white/5 md:group-data-[sidebar=closed]/app:justify-center {{ $focus }}">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#1A4731] text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1 {{ $railHide }}">
                        <span class="block truncate text-[13px] font-semibold">{{ $user->name }}</span>
                        @if ($user->role === 'villager')
                            <x-t class="block truncate text-[11px] text-gray-400 dark:text-[#6F8277]" en="Villager" id="Warga" />
                        @else
                            <span class="block truncate text-[11px] text-gray-400 dark:text-[#6F8277]">{{ $user->department ?? ucfirst($user->role) }}</span>
                        @endif
                    </span>
                    <svg class="shrink-0 text-gray-400 dark:text-[#6F8277] {{ $railHide }}" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                    <span class="{{ $railTip }}" aria-hidden="true">{{ $user->name }}</span>
                </button>
            @else
                <a href="{{ route('login') }}" aria-label="Masuk / Daftar"
                   class="group/tip relative flex h-10 items-center justify-center gap-2 rounded-xl bg-[#E8F0EA] dark:bg-[#1E3428] px-3 text-xs font-semibold text-[#1A4731] dark:text-[#8FD3AC] transition-colors hover:bg-[#dbe8de] dark:hover:bg-[#25402F] md:group-data-[sidebar=closed]/app:px-0 {{ $focus }}">
                    <svg class="shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                    <x-t class="{{ $railHide }}" en="Log in / Register" id="Masuk / Daftar" />
                    <x-t class="{{ $railTip }}" en="Log in / Register" id="Masuk / Daftar" aria-hidden="true" />
                </a>
                <x-t tag="p" class="mt-1.5 text-center text-[11px] text-gray-400 dark:text-[#6F8277] {{ $railHide }}" en="to track your reports" id="untuk melacak laporan Anda" />
            @endauth
        </div>
    </aside>
    </div>

    {{-- ── Main ── --}}
    <main class="flex min-w-0 flex-1 flex-col">

        {{-- Header --}}
        <header class="flex h-14 shrink-0 items-center gap-2 border-b border-gray-200/70 dark:border-white/10 bg-[#F7F5F0]/90 dark:bg-[#0F1512]/90 px-3 backdrop-blur sm:px-4">
            <button type="button" data-sidebar-toggle aria-controls="bd-sidebar" aria-label="Buka riwayat"
                    class="flex size-10 items-center justify-center rounded-lg text-[#4A5E50] dark:text-[#9AAEA1] hover:bg-black/5 dark:hover:bg-white/5 md:hidden {{ $focus }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <div class="flex min-w-0 items-center gap-2">
                <div class="flex size-8 shrink-0 items-center justify-center text-[#1A4731] dark:text-[#8FD3AC]">{!! $sariAvatar !!}</div>
                <div class="min-w-0 leading-tight">
                    <p class="text-sm font-bold">Sari</p>
                    <p class="flex items-center gap-1 text-[11px] text-green-700 dark:text-[#8FD3AC]"><span class="size-1.5 rounded-full bg-green-600"></span><x-t en="Village assistant" id="Asisten desa" /></p>
                </div>
            </div>
            <div class="ml-auto flex items-center gap-2">
                {{-- Bell partial is styled by design-system.css elsewhere; restyled here --}}
                <div class="[&_.bell-badge]:absolute [&_.bell-badge]:-top-0.5 [&_.bell-badge]:-right-0.5 [&_.bell-badge]:h-4 [&_.bell-badge]:min-w-4 [&_.bell-badge]:rounded-full [&_.bell-badge]:bg-red-500 [&_.bell-badge]:px-1 [&_.bell-badge]:text-center [&_.bell-badge]:text-[10px] [&_.bell-badge]:leading-4 [&_.bell-badge]:font-bold [&_.bell-badge]:text-white [&_.bell-btn]:relative [&_.bell-btn]:flex [&_.bell-btn]:size-8 [&_.bell-btn_svg]:size-[18px] [&_.bell-btn]:items-center [&_.bell-btn]:justify-center [&_.bell-btn]:rounded-full [&_.bell-btn]:text-[#4A5E50] [&_.bell-btn]:dark:text-[#9AAEA1] [&_.bell-btn]:transition-colors [&_.bell-btn]:hover:bg-black/5 [&_.bell-btn]:dark:hover:bg-white/5 [&_.bell-btn]:hover:text-[#1A4731] [&_.bell-btn]:dark:hover:text-[#8FD3AC]">
                    @include('partials.notif-bell')
                </div>
                <div role="group" aria-label="Language selector" class="{{ $pill }}">
                    <span class="{{ $pillKnob }}" aria-hidden="true"></span>
                    <button type="button" data-lang-toggle="en" aria-label="Switch to English" class="{{ $pillBtn }} {{ $locale === 'en' ? 'active' : '' }}">EN</button>
                    <button type="button" data-lang-toggle="id" aria-label="Switch to Indonesian" class="{{ $pillBtn }} lang-id {{ $locale === 'id' ? 'active' : '' }}">ID</button>
                </div>
            </div>
        </header>

        {{-- Scroll area: message list + typing indicator + ticket banner --}}
        <div id="chatScroll" class="relative min-h-0 flex-1 overflow-y-auto">
            {{-- Soft brand wash at the top (app.css .bd-wash-top); it scrolls
                 away with the conversation, so messages sit on the plain page --}}
            <div class="bd-wash-top pointer-events-none absolute inset-x-0 top-0 h-[460px]" aria-hidden="true"></div>
            <div class="relative mx-auto flex min-h-full w-full max-w-3xl flex-col px-4 py-6 sm:px-6">
                <div id="chatMessages" class="flex flex-col gap-7 {{ $messages->isEmpty() ? 'my-auto' : '' }}">
                    @if ($messages->isEmpty())
                        {{-- Empty state --}}
                        <div id="welcomeScreen" class="flex flex-col items-center py-6 text-center">
                            <div class="flex size-20 items-center justify-center text-[#1A4731] dark:text-[#8FD3AC]">
                                @include('partials.bantu-mark', ['size' => 80] + $mark)
                            </div>
                            @auth
                                <p class="mt-5 text-sm font-medium text-[#2A6B4B] dark:text-[#8FD3AC]">
                                    <x-t en="Welcome back," id="Selamat datang kembali," /> {{ $user->name }}!
                                </p>
                            @endauth
                            <h1 class="{{ auth()->check() ? 'mt-1.5' : 'mt-5' }} text-2xl font-bold tracking-[-0.02em]"><x-t en="Hi! I'm Sari." id="Halo! Saya Sari." /></h1>
                            <x-t tag="p" class="mt-2 max-w-md text-sm leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]"
                                 en="Ask me about village services, or report a problem you're facing."
                                 id="Tanya saya tentang layanan desa, atau laporkan masalah Anda." />

                            <div class="mt-6 flex max-w-lg flex-wrap justify-center gap-2">
                                @foreach ([
                                    ['How to submit a report', 'Cara kirim laporan', 'Bagaimana cara mengirim laporan pengaduan?'],
                                    ['My report status', 'Status laporan saya', 'Bagaimana cara cek status laporan saya?'],
                                    ['Village services', 'Layanan desa', 'Apa saja layanan yang tersedia di kantor desa?'],
                                    ['Contact the office', 'Hubungi kantor desa', 'Bagaimana cara menghubungi kantor desa?'],
                                ] as [$en, $id, $prompt])
                                    <button type="button" onclick="fillAndSend(@js($prompt))"
                                            class="rounded-full border border-gray-200 dark:border-white/10 bg-white dark:bg-[#161E1A] px-4 py-2 text-[13px] text-[#0F1A12] dark:text-[#E6ECE8] transition-all hover:-translate-y-0.5 hover:border-[#1A4731] hover:bg-[#1A4731] hover:text-white {{ $focus }}">
                                        <x-t :en="$en" :id="$id" />
                                    </button>
                                @endforeach
                            </div>

                            @guest
                                <a href="{{ route('login') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium text-[#4A5E50] dark:text-[#9AAEA1] transition-colors hover:bg-[#E8F0EA] dark:hover:bg-[#1E3428] hover:text-[#1A4731] dark:hover:text-[#8FD3AC] {{ $focus }}">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                                    <x-t en="Log in to track your reports" id="Masuk untuk lacak laporan Anda" />
                                </a>
                            @endguest
                        </div>
                    @else
                        @foreach ($messages as $msg)
                            @if ($msg->role === 'assistant')
                                <div>
                                    <div class="{{ $sariText }}">
                                        {!! '<p>' . str_replace(["\n\n", "\n"], ['</p><p>', '<br>'], e($msg->content)) . '</p>' !!}
                                        @if (! empty($msg->sources))
                                            <p class="mt-2 text-[11px] text-gray-400 dark:text-[#6F8277]">
                                                <x-t en="Source:" id="Sumber:" />
                                                {{ collect($msg->sources)->map(fn ($s) => pathinfo($s, PATHINFO_FILENAME))->join(', ') }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="flex justify-end">
                                    <div class="{{ $userBubble }}">{{ $msg->content }}</div>
                                </div>
                            @endif
                            @if ($msg->suggest_ticket)
                                {!! $ticketBanner !!}
                            @endif
                        @endforeach
                    @endif
                </div>

                {{-- Typing indicator --}}
                <div id="typingIndicator" class="mt-7" style="display:none">
                    {{-- Sari "thinking": the mark morphs while the reply is generated (see .bd-thinking) --}}
                    <div class="bd-anim bd-thinking inline-flex size-8 origin-center animate-[bd-sway_3s_ease-in-out_infinite] items-center justify-center text-[#1A4731] dark:text-[#8FD3AC]" role="status" aria-label="Sari sedang mengetik">
                        @include('partials.bantu-mark', ['size' => 32] + $mark)
                    </div>
                </div>

                {{-- Ticket banner (shown by JS when Sari suggests a ticket) --}}
                <div id="ticketBannerDynamic" class="mt-4" style="display:none">
                    {!! $ticketBanner !!}
                </div>
            </div>
        </div>

        {{-- Input --}}
        <div class="shrink-0 bg-linear-to-t from-[#F7F5F0] dark:from-[#0F1512] via-[#F7F5F0] dark:via-[#0F1512] to-[#F7F5F0]/0 dark:to-[#0F1512]/0 px-4 pt-2 pb-3 sm:px-6">
            <div class="mx-auto max-w-3xl">
                {{-- Frozen chat (Sari suggested a report): shown by the server, or by freezeChat() --}}
                <p id="bdFrozenNote" class="mb-2 text-center text-[13px] text-[#4A5E50] dark:text-[#9AAEA1]" @unless ($chatFrozen) hidden @endunless>
                    <x-t en="Sari suggested sending a report, so this chat is closed." id="Sari menyarankan kirim laporan, jadi chat ini ditutup." />
                    <a href="{{ route('chat.reset') }}" class="font-semibold text-[#1A4731] underline-offset-2 hover:underline dark:text-[#8FD3AC] {{ $focus }}"><x-t en="Start a new chat" id="Mulai chat baru" /></a>
                </p>
                <div class="flex items-center gap-2 rounded-full border border-gray-200 dark:border-white/10 bg-white dark:bg-[#161E1A] py-1.5 pr-1.5 pl-5 shadow-[0_4px_16px_rgba(15,26,18,0.06)] transition focus-within:border-[#1A4731]/40 dark:focus-within:border-[#8FD3AC]/40 focus-within:ring-4 focus-within:ring-[#1A4731]/8 has-[input:disabled]:bg-gray-50 dark:has-[input:disabled]:bg-white/5 has-[input:disabled]:shadow-none">
                    {{-- Placeholder swapped by the lang listener below (not lang.js's
                         'chat-input-ph' key, which says "Tanya Sari sesuatu...") --}}
                    @php
                        $ph = $chatFrozen ? ['Chat closed — report suggested', 'Chat ditutup — laporan disarankan'] : ['Ask Sari...', 'Tanya Sari...'];
                    @endphp
                    <input type="text" id="messageInput" data-ph-en="{{ $ph[0] }}" data-ph-id="{{ $ph[1] }}"
                           placeholder="{{ $locale === 'en' ? $ph[0] : $ph[1] }}" autocomplete="off" maxlength="1000"
                           aria-label="Pesan untuk Sari" @disabled($chatFrozen)
                           class="min-w-0 flex-1 bg-transparent py-1.5 text-[15px] outline-none placeholder:text-gray-400 disabled:cursor-not-allowed dark:placeholder:text-[#6F8277]">
                    <button type="button" id="sendBtn" onclick="sendMessage()" aria-label="Kirim" @disabled($chatFrozen)
                            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#1A4731] text-white transition-colors hover:bg-[#2A6B4B] disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-[#1A4731] {{ $focus }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                    </button>
                </div>
                <x-t tag="p" class="mt-2 text-center text-xs text-gray-400 dark:text-[#6F8277]"
                     en="Sari can make mistakes — check important information with village officials."
                     id="Sari bisa keliru — periksa informasi penting dengan perangkat desa." />
            </div>
        </div>
    </main>
</div>

<script>
// ── Sidebar: open by default on desktop, closed on mobile. Desktop choice is
// remembered per browser; mobile closes on backdrop tap / Escape.
// Desktop rail: hovering the toggle "peeks" the full sidebar as an overlay;
// leaving the sidebar hides it again, clicking the toggle pins it open.
(function () {
    var app = document.getElementById('bd-app');
    var sidebar = document.getElementById('bd-sidebar');
    var desktop = window.matchMedia('(min-width: 768px)');
    var canHover = window.matchMedia('(hover: hover)');
    var leaveTimer;
    function set(open) {
        app.dataset.sidebar = open ? 'open' : 'closed';
        if (desktop.matches) { try { localStorage.setItem('bd-chat-sidebar', app.dataset.sidebar); } catch (e) {} }
    }
    function initial() {
        if (!desktop.matches) return 'closed';
        try { return localStorage.getItem('bd-chat-sidebar') || 'open'; } catch (e) { return 'open'; }
    }
    app.dataset.sidebar = initial();
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () { set(app.dataset.sidebar !== 'open'); });
    });
    // Peek is never saved — only a click (set) changes the remembered choice.
    // A click while peeking pins it open, since the state isn't 'open'.
    sidebar.querySelector('[data-sidebar-toggle]').addEventListener('mouseenter', function () {
        if (desktop.matches && canHover.matches && app.dataset.sidebar === 'closed') app.dataset.sidebar = 'peek';
    });
    sidebar.addEventListener('mouseenter', function () { clearTimeout(leaveTimer); });
    sidebar.addEventListener('mouseleave', function () {
        if (app.dataset.sidebar !== 'peek') return;
        // Short grace period so brushing past the edge doesn't snap it shut
        leaveTimer = setTimeout(function () {
            if (app.dataset.sidebar === 'peek') app.dataset.sidebar = 'closed';
        }, 250);
    });
    document.getElementById('bd-backdrop').addEventListener('click', function () { set(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (app.dataset.sidebar === 'peek') app.dataset.sidebar = 'closed';
        else if (!desktop.matches && app.dataset.sidebar === 'open') set(false);
    });
    desktop.addEventListener('change', function () { app.dataset.sidebar = initial(); });
})();

// ── Account menu: toggle, close on outside click / Escape
(function () {
    var btn = document.getElementById('bd-account-btn');
    if (!btn) return; // guest
    var menu = document.getElementById('bd-account-menu');
    function set(open) { menu.hidden = !open; btn.setAttribute('aria-expanded', open); }
    btn.addEventListener('click', function () { set(menu.hidden); });
    document.addEventListener('click', function (e) {
        if (!menu.hidden && !menu.contains(e.target) && !btn.contains(e.target)) set(false);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !menu.hidden) { set(false); btn.focus(); }
    });
})();

// ── Input placeholder follows the EN/ID toggle
document.querySelectorAll('[data-lang-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById('messageInput');
        input.placeholder = input.dataset[btn.dataset.langToggle === 'en' ? 'phEn' : 'phId'];
    });
});

// ── Chat (send logic unchanged; rendering restyled) ──
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
function formatContent(text) {
    const escaped = text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    return '<p>' + escaped.replace(/\n\n/g,'</p><p>').replace(/\n/g,'<br>') + '</p>';
}

function scrollToBottom(smooth) {
    const scroller = document.getElementById('chatScroll');
    scroller.scrollTo({ top: scroller.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
}

// First message of a new chat: list it in the sidebar right away (server
// renders it there on the next page load anyway).
function addCurrentChatToHistory(text) {
    const nav = document.querySelector('nav[aria-label="Riwayat chat"]');
    if (!nav || nav.querySelector('[aria-current="page"]')) return;
    const hint = nav.querySelector('[data-history-empty]');
    if (hint) hint.remove();
    let list = nav.querySelector('ul[data-group="today"]');
    if (!list) {
        const label = document.createElement('p');
        label.className = 'mt-4 mb-1.5 px-2 text-[11px] font-semibold tracking-wide text-gray-400 dark:text-[#6F8277] uppercase';
        label.dataset.en = 'Today'; label.dataset.id = 'Hari Ini';
        label.textContent = document.documentElement.lang === 'en' ? 'Today' : 'Hari Ini';
        list = document.createElement('ul');
        list.dataset.group = 'today';
        list.className = 'space-y-0.5';
        nav.prepend(label, list);
    }
    const li = document.createElement('li');
    const a = document.createElement('a');
    a.href = '#';
    a.setAttribute('aria-current', 'page');
    a.className = 'block truncate rounded-lg bg-[#E8F0EA] dark:bg-[#1E3428] px-2 py-2 text-[13px] font-medium text-[#1A4731] dark:text-[#8FD3AC]';
    a.textContent = text.length > 48 ? text.slice(0, 47) + '…' : text;
    li.appendChild(a);
    list.prepend(li);
}

function appendMessage(role, content, suggestTicket, sources) {
    const container = document.getElementById('chatMessages');
    if (role === 'user') addCurrentChatToHistory(content);

    // Remove welcome screen on first message
    const welcome = document.getElementById('welcomeScreen');
    if (welcome) { welcome.remove(); container.classList.remove('my-auto'); }

    if (role === 'assistant') {
        const row = document.createElement('div');
        row.className = 'bd-anim animate-[bd-in-left_.3s_ease-out]';

        const bubble = document.createElement('div');
        bubble.className = @json($sariText);
        bubble.innerHTML = formatContent(content);

        if (sources && sources.length > 0) {
            const sourceText = document.createElement('p');
            sourceText.className = 'mt-2 text-[11px] text-gray-400 dark:text-[#6F8277]';
            const sourceNames = sources.map(s => s.replace(/\.[^/.]+$/, ''));
            sourceText.textContent = 'Sumber: ' + sourceNames.join(', ');
            bubble.appendChild(sourceText);
        }

        row.appendChild(bubble);
        container.appendChild(row);

        if (suggestTicket) {
            document.getElementById('ticketBannerDynamic').style.display = 'block';
        }

    } else {
        const row = document.createElement('div');
        row.className = 'bd-anim flex justify-end animate-[bd-in-right_.3s_ease-out]';
        const bubble = document.createElement('div');
        bubble.className = @json($userBubble);
        bubble.textContent = content;
        row.appendChild(bubble);
        container.appendChild(row);
    }

    scrollToBottom(true);
}

// ── Freeze: once Sari suggests a report, this chat takes no more messages
// (ChatController::send answers 409 too). The user sends the report or
// starts a new chat.
let chatFrozen = @json($chatFrozen);

function freezeChat() {
    chatFrozen = true;
    const input = document.getElementById('messageInput');
    input.value = '';
    input.disabled = true;
    document.getElementById('sendBtn').disabled = true;
    input.dataset.phEn = 'Chat closed — report suggested';
    input.dataset.phId = 'Chat ditutup — laporan disarankan';
    const en = document.querySelector('[data-lang-toggle="en"].active');
    input.placeholder = en ? input.dataset.phEn : input.dataset.phId;
    document.getElementById('bdFrozenNote').hidden = false;
}

async function sendMessage() {
    const input  = document.getElementById('messageInput');
    const btn    = document.getElementById('sendBtn');
    const message = input.value.trim();
    if (!message || chatFrozen) return;

    appendMessage('user', message);
    const userRow = document.getElementById('chatMessages').lastElementChild;
    input.value = '';
    btn.disabled = true;
    document.getElementById('typingIndicator').style.display = 'flex';
    scrollToBottom(true);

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
        document.getElementById('typingIndicator').style.display = 'none';
        if (data.frozen) {
            // Frozen in another tab — the message wasn't saved
            userRow?.remove();
            freezeChat();
            return;
        }
        appendMessage('assistant', data.message, data.suggest_ticket, data.sources);
        if (data.suggest_ticket) {
            freezeChat();
            return;
        }
    } catch (e) {
        document.getElementById('typingIndicator').style.display = 'none';
        appendMessage('assistant', 'Layanan AI tidak dapat dihubungi. Silakan coba lagi sebentar.', false, []);
    }

    btn.disabled = false;
    input.focus();
}

function fillAndSend(text) {
    const input = document.getElementById('messageInput');
    if (input && !chatFrozen) {
        input.value = text;
        input.focus();
        // Brief delay so the user sees what was typed before it sends
        setTimeout(() => sendMessage(), 300);
    }
}

document.getElementById('messageInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) sendMessage();
});

scrollToBottom(false);
</script>
</body>
</html>
