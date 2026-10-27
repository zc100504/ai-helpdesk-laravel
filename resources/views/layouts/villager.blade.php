<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    {{-- Tailwind shell for logged-in villager pages (My Reports, ticket
         status, notifications, layouts/account). Like chat/ticket.create it
         skips layouts/head (design-system.css's reset would beat Tailwind)
         and repeats the language bits. Supports dark mode (theme-init).
         Optional vars from the child view:
           $back     = [url, en, id]  back link (default: chat)
           $hideBell = true           e.g. on the notifications page --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Bantu Desa</title>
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
    [$backUrl, $backEn, $backId] = $back ?? [route('chat.index'), 'Back to chat', 'Kembali ke chat'];

    // EN/ID sliding pill — same component as home/login/chat
    $pill     = 'group/lang relative grid grid-cols-2 rounded-full border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 p-0.5';
    $pillKnob = 'pointer-events-none absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-full bg-[#1A4731] transition-all duration-200 group-has-[.lang-id.active]/lang:translate-x-full';
    $pillBtn  = "relative z-10 rounded-full px-2.5 py-0.5 text-xs font-medium text-[#4A5E50] dark:text-[#9AAEA1] transition-all duration-200 before:absolute before:inset-x-0 before:-inset-y-3 before:content-[''] hover:text-[#1A4731] dark:hover:text-[#8FD3AC] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B] [&.active]:text-white [&.active]:hover:text-white";
    $headerFocus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
@endphp

<body class="min-h-dvh bg-[#F7F5F0] dark:bg-[#0F1512] text-[#0F1A12] dark:text-[#E6ECE8] antialiased">

    {{-- Header spans the full width (back link far left, bell + EN/ID far
         right, like the chat header); only the content below is centred --}}
    <header class="sticky top-0 z-10 border-b border-gray-200/70 dark:border-white/10 bg-[#F7F5F0]/90 dark:bg-[#0F1512]/90 backdrop-blur">
        <div class="flex h-14 items-center justify-between gap-3 px-4 sm:px-6">
            {{-- Same back link as auth/login, auth/register, ticket/create --}}
            <a href="{{ $backUrl }}" class="-ml-1 inline-flex items-center gap-1 rounded-lg px-1 py-3 text-xs text-gray-400 dark:text-[#6F8277] transition-colors hover:text-gray-700 dark:hover:text-[#E6ECE8] {{ $headerFocus }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                <x-t :en="$backEn" :id="$backId" />
            </a>
            <div class="flex items-center gap-2">
                @unless ($hideBell ?? false)
                    {{-- Bell partial is styled by design-system.css elsewhere; restyled here (same as chat) --}}
                    <div class="[&_.bell-badge]:absolute [&_.bell-badge]:-top-0.5 [&_.bell-badge]:-right-0.5 [&_.bell-badge]:h-4 [&_.bell-badge]:min-w-4 [&_.bell-badge]:rounded-full [&_.bell-badge]:bg-red-500 [&_.bell-badge]:px-1 [&_.bell-badge]:text-center [&_.bell-badge]:text-[10px] [&_.bell-badge]:leading-4 [&_.bell-badge]:font-bold [&_.bell-badge]:text-white [&_.bell-btn]:relative [&_.bell-btn]:flex [&_.bell-btn]:size-8 [&_.bell-btn_svg]:size-[18px] [&_.bell-btn]:items-center [&_.bell-btn]:justify-center [&_.bell-btn]:rounded-full [&_.bell-btn]:text-[#4A5E50] [&_.bell-btn]:dark:text-[#9AAEA1] [&_.bell-btn]:transition-colors [&_.bell-btn]:hover:bg-black/5 [&_.bell-btn]:dark:hover:bg-white/5 [&_.bell-btn]:hover:text-[#1A4731] [&_.bell-btn]:dark:hover:text-[#8FD3AC]">
                        @include('partials.notif-bell')
                    </div>
                @endunless
                <div role="group" aria-label="Language selector" class="{{ $pill }}">
                    <span class="{{ $pillKnob }}" aria-hidden="true"></span>
                    <button type="button" data-lang-toggle="en" aria-label="Switch to English" class="{{ $pillBtn }} {{ $locale === 'en' ? 'active' : '' }}">EN</button>
                    <button type="button" data-lang-toggle="id" aria-label="Switch to Indonesian" class="{{ $pillBtn }} lang-id {{ $locale === 'id' ? 'active' : '' }}">ID</button>
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 pt-8 pb-16 sm:px-6 sm:pt-10">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
