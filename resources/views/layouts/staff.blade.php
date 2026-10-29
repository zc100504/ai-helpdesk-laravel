<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    {{-- Tailwind shell for staff pages (admin + PIC/Kepala Desa) — same
         look as the villager pages and the chat sidebar (icon rail, hover-peek,
         rail tooltips). Indonesian; $lang (AppServiceProvider composer) only
         switches nav + headings for the admin's developer EN toggle.
         Like the other Tailwind pages it skips layouts/head (design-system.css's
         reset would beat Tailwind). Light only.
         Child sections: title, content; stacks: head, scripts. --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    @php
        $user    = auth()->user();
        $isAdmin = $user->role === 'admin';
    @endphp
    <title>@yield('title') | {{ $isAdmin ? 'Admin' : 'PIC' }} Bantu Desa</title>
    <meta name="theme-color" content="#1A4731">
    {{-- Light/dark (per browser, same choice as the villager Settings) — before paint --}}
    @include('partials.theme-init')
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }</style>
    @stack('head')
</head>

@php
    $en = $lang === 'en';
    $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';

    // Same sidebar recipe as chat/index: labels hide on the collapsed desktop
    // rail; $railTip shows the name beside a rail icon (closed rail only)
    $railHide = 'md:group-data-[sidebar=closed]/app:hidden';
    $railTip  = 'pointer-events-none absolute left-full top-1/2 z-50 ml-2.5 hidden -translate-y-1/2 whitespace-nowrap rounded-lg bg-[#0F1A12] px-2.5 py-1.5 text-xs font-medium text-white shadow-lg dark:bg-[#E6ECE8] dark:text-[#0F1512] md:group-data-[sidebar=closed]/app:group-hover/tip:block md:group-data-[sidebar=closed]/app:group-focus-visible/tip:block';
    $navItem  = 'group/tip relative flex h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors md:group-data-[sidebar=closed]/app:justify-center md:group-data-[sidebar=closed]/app:px-0';
    $navIdle  = 'text-ink/80 hover:bg-hover hover:text-brand';
    $navOn    = 'bg-sage font-semibold text-brand';
    $menuItem = 'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] text-ink transition-colors hover:bg-hover';

    $icon = fn (string $paths) => '<svg class="shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';

    if ($isAdmin) {
        $openCount ??= \App\Models\Ticket::where('status', 'open')->count();
        $nav = [
            ['admin.tickets.index', 'admin.tickets.*', 'Support Tickets', 'Laporan Masuk', '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8z"/><path d="M13 6v2M13 11v2M13 16v2"/>', $openCount],
            ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'Dasbor', '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>', 0],
            ['admin.staff.index', 'admin.staff.*', 'Manage Staff', 'Kelola Staf', '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>', 0],
            ['admin.users.index', 'admin.users.*', 'Manage Villagers', 'Kelola Warga', '<circle cx="10" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 12 0v1"/><path d="M16 11l2 2 4-4"/>', 0],
            ['admin.audit.index', 'admin.audit.*', 'Audit Logs', 'Log Aktivitas', '<path d="M9 12h6M9 16h6M8 3h8l3 3v13a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M9 8h3"/>', 0],
            ['admin.ml.index', 'admin.ml.*', 'ML Settings', 'Pengaturan AI', '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v4M15 1v4M9 19v4M15 19v4M1 9h4M1 15h4M19 9h4M19 15h4"/>', 0],
        ];
    } else {
        $nav = [
            ['pic.tickets.index', 'pic.tickets.*', 'My Tickets', 'Laporan Saya', '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8z"/><path d="M13 6v2M13 11v2M13 16v2"/>', 0],
            ['pic.resolved', 'pic.resolved', 'My Resolved Tickets', 'Tiket Diselesaikan', '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>', 0],
        ];
    }
    $roleLabel = match ($user->role) {
        'admin'       => $en ? 'Village Admin' : 'Admin Desa',
        'kepala_desa' => 'Kepala Desa',
        default       => $user->department ?? 'PIC',
    };

    $flashes = [
        'success' => ['bd-alert-success', '<path d="M20 6 9 17l-5-5"/>'],
        'info'    => ['bd-alert-info', '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>'],
        'warning' => ['bd-alert-warning', '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>'],
        'error'   => ['bd-alert-error', '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>'],
    ];
@endphp

<body class="h-dvh overflow-hidden bg-page text-ink antialiased">
<div id="bd-app" data-sidebar="open" class="group/app flex h-full">

    {{-- Mobile backdrop (tap to close) --}}
    <div id="bd-backdrop" class="fixed inset-0 z-30 hidden bg-black/30 md:hidden group-data-[sidebar=open]/app:block group-data-[sidebar=open]/app:md:hidden"></div>

    {{-- ── Sidebar ── wrapper keeps the rail's width in the layout so the
         peek overlay floats over the page instead of pushing it --}}
    <div class="md:relative md:w-64 md:shrink-0 md:transition-[width] md:duration-200 md:group-data-[sidebar=closed]/app:w-16 md:group-data-[sidebar=peek]/app:w-16">
    <aside id="bd-sidebar"
           class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-line bg-surface transition-[transform,width,box-shadow] duration-200 group-data-[sidebar=open]/app:translate-x-0 md:absolute md:translate-x-0 md:group-data-[sidebar=closed]/app:w-16 md:group-data-[sidebar=peek]/app:shadow-[8px_0_32px_rgba(15,26,18,0.14)]">

        {{-- Logo + toggle (toggle stays at the left while peeking) --}}
        <div class="flex h-14 shrink-0 items-center justify-between gap-2 px-3 md:group-data-[sidebar=peek]/app:flex-row-reverse md:group-data-[sidebar=peek]/app:justify-end">
            <a href="{{ route($nav[0][0]) }}" class="flex min-w-0 items-center gap-2 rounded-lg px-1 md:group-data-[sidebar=closed]/app:hidden {{ $focus }}">
                <span class="flex size-7 shrink-0 items-center justify-center text-brand">
                    @include('partials.bantu-mark', ['size' => 28, 'color' => 'currentColor', 'cut' => 'var(--bd-cut-surface)'])
                </span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-bold text-brand">Bantu Desa</span>
                    <span class="block truncate text-[11px] font-medium text-faint">{{ $isAdmin ? ($en ? 'Admin Panel' : 'Panel Admin') : 'Panel PIC' }}</span>
                </span>
            </a>
            <button type="button" data-sidebar-toggle aria-controls="bd-sidebar" aria-label="Buka/tutup menu"
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg text-muted transition-colors hover:bg-hover hover:text-brand {{ $focus }}">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/></svg>
            </button>
        </div>

        {{-- Navigation --}}
        {{-- Scrolls when open; on the closed rail it must not clip the
             tooltips that pop out to the right of each icon --}}
        <nav aria-label="Menu" class="min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-2 md:group-data-[sidebar=closed]/app:overflow-visible">
            @foreach ($nav as [$route, $match, $labelEn, $labelId, $paths, $badge])
                @php $label = $en ? $labelEn : $labelId; $active = request()->routeIs($match); @endphp
                <a href="{{ route($route) }}" aria-label="{{ $label }}" @if ($active) aria-current="page" @endif
                   class="{{ $navItem }} {{ $active ? $navOn : $navIdle }} {{ $focus }}">
                    <span class="relative flex">
                        {!! $icon($paths) !!}
                        @if ($badge > 0)
                            {{-- Rail: a dot on the icon stands in for the count --}}
                            <span class="absolute -top-1 -right-1 hidden size-2 rounded-full bg-amber-500 ring-2 ring-surface md:group-data-[sidebar=closed]/app:block" aria-hidden="true"></span>
                        @endif
                    </span>
                    <span class="min-w-0 flex-1 truncate {{ $railHide }}">{{ $label }}</span>
                    @if ($badge > 0)
                        <span class="rounded-full bg-amber-100 dark:bg-amber-500/15 px-2 text-[11px] leading-5 font-bold text-amber-800 dark:text-amber-300 {{ $railHide }}">{{ $badge > 99 ? '99+' : $badge }}</span>
                    @endif
                    <span class="{{ $railTip }}" aria-hidden="true">{{ $label }}{{ $badge > 0 ? " ($badge)" : '' }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Account (menu opens upward, like the chat) --}}
        <div class="relative mt-auto shrink-0 border-t border-line-soft p-2">
            <div id="bd-account-menu" hidden
                 class="absolute bottom-full left-2 z-50 mb-1.5 w-[calc(100%-1rem)] min-w-60 rounded-xl border border-line bg-surface p-1.5 shadow-[0_12px_32px_rgba(15,26,18,0.14)]">
                <div class="border-b border-line-soft px-2.5 pt-1.5 pb-2.5">
                    <p class="truncate text-[13px] font-semibold">{{ $user->name }}</p>
                    <p class="truncate text-xs text-faint">{{ $user->email ?? $user->phone }}</p>
                </div>
                <div class="py-1">
                    <a href="{{ route('notifications.index') }}" class="{{ $menuItem }} {{ $focus }}">
                        <svg class="shrink-0 text-muted" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        {{ $en ? 'Notifications' : 'Notifikasi' }}
                    </a>
                </div>
                {{-- Appearance: same three choices as the villager Settings → Tampilan --}}
                <div class="border-t border-line-soft px-2.5 pt-2 pb-2">
                    <p class="mb-1.5 text-[11px] font-semibold tracking-wide text-faint uppercase">{{ $en ? 'Appearance' : 'Tampilan' }}</p>
                    <div role="radiogroup" aria-label="{{ $en ? 'Appearance' : 'Tampilan' }}" class="grid grid-cols-3 gap-1 rounded-lg bg-hover p-0.5">
                        @foreach ([['light', 'sun', $en ? 'Light' : 'Terang'], ['dark', 'moon', $en ? 'Dark' : 'Gelap'], ['system', 'monitor', $en ? 'System' : 'Sistem']] as [$value, $iconName, $label])
                            <button type="button" role="radio" aria-checked="false" data-theme-choice="{{ $value }}"
                                    class="flex cursor-pointer items-center justify-center gap-1 rounded-md py-1.5 text-[11px] font-semibold text-muted transition-colors hover:text-ink aria-checked:bg-surface aria-checked:text-ink aria-checked:shadow-sm {{ $focus }}">
                                @include('partials.icon', ['name' => $iconName, 'size' => 13])
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}" class="border-t border-line-soft pt-1">
                    @csrf
                    <button type="submit" class="{{ $menuItem }} cursor-pointer hover:bg-red-50 hover:text-red-600 {{ $focus }}">
                        <svg class="shrink-0" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        {{ $en ? 'Log Out' : 'Keluar' }}
                    </button>
                </form>
            </div>

            <button type="button" id="bd-account-btn" aria-expanded="false" aria-controls="bd-account-menu" aria-label="{{ $user->name }}"
                    class="group/tip relative flex w-full cursor-pointer items-center gap-2.5 rounded-xl p-1.5 text-left transition-colors hover:bg-hover aria-expanded:bg-hover md:group-data-[sidebar=closed]/app:justify-center {{ $focus }}">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#1A4731] text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="min-w-0 flex-1 {{ $railHide }}">
                    <span class="block truncate text-[13px] font-semibold">{{ $user->name }}</span>
                    <span class="block truncate text-[11px] text-faint">{{ $roleLabel }}</span>
                </span>
                <svg class="shrink-0 text-faint {{ $railHide }}" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                <span class="{{ $railTip }}" aria-hidden="true">{{ $user->name }}</span>
            </button>
        </div>
    </aside>
    </div>

    {{-- ── Main ── --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-14 shrink-0 items-center gap-2 border-b border-line bg-page/90 px-3 backdrop-blur sm:px-4">
            <button type="button" data-sidebar-toggle aria-controls="bd-sidebar" aria-label="Buka menu"
                    class="flex size-10 items-center justify-center rounded-lg text-muted hover:bg-hover md:hidden {{ $focus }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            @isset ($back)
                {{-- Back link lives in the header (stays put while the page
                     scrolls). Child: @extends('layouts.staff', ['back' => [url, label]]) --}}
                <a href="{{ $back[0] }}" class="inline-flex min-w-0 items-center gap-1 rounded-lg py-2 pr-2.5 pl-1.5 text-[13px] font-medium text-muted transition-colors hover:bg-hover hover:text-brand {{ $focus }}">
                    @include('partials.icon', ['name' => 'chevron-left', 'size' => 16])
                    <span class="truncate">{{ $back[1] }}</span>
                </a>
            @else
                {{-- Logo in the header on mobile only (the sidebar is off-canvas there) --}}
                <span class="flex items-center gap-2 md:hidden">
                    <span class="flex size-6 text-brand">@include('partials.bantu-mark', ['size' => 24, 'color' => 'currentColor', 'cut' => 'var(--bd-cut)'])</span>
                    <span class="text-sm font-bold text-brand">Bantu Desa</span>
                </span>
            @endisset

            <div class="ml-auto flex items-center gap-2">
                {{-- Bell partial (shared with villager pages) restyled — same as chat --}}
                <div class="[&_.bell-badge]:absolute [&_.bell-badge]:-top-0.5 [&_.bell-badge]:-right-0.5 [&_.bell-badge]:h-4 [&_.bell-badge]:min-w-4 [&_.bell-badge]:rounded-full [&_.bell-badge]:bg-red-500 [&_.bell-badge]:px-1 [&_.bell-badge]:text-center [&_.bell-badge]:text-[10px] [&_.bell-badge]:leading-4 [&_.bell-badge]:font-bold [&_.bell-badge]:text-white [&_.bell-btn]:relative [&_.bell-btn]:flex [&_.bell-btn]:size-9 [&_.bell-btn_svg]:size-[19px] [&_.bell-btn]:items-center [&_.bell-btn]:justify-center [&_.bell-btn]:rounded-full [&_.bell-btn]:text-muted [&_.bell-btn]:transition-colors [&_.bell-btn]:hover:bg-hover [&_.bell-btn]:hover:text-brand">
                    @include('partials.notif-bell')
                </div>
                @if ($isAdmin)
                    {{-- Developer-only language toggle — intentionally discreet --}}
                    <button type="button" id="admin-lang-toggle" data-next="{{ $en ? 'id' : 'en' }}"
                            aria-label="Ganti bahasa / switch language"
                            class="cursor-pointer rounded-md px-1.5 py-1 text-[11px] tracking-wider text-muted opacity-40 transition-opacity select-none hover:opacity-80 {{ $focus }}">
                        <span class="{{ $en ? '' : 'font-bold' }}">ID</span> | <span class="{{ $en ? 'font-bold' : '' }}">EN</span>
                    </button>
                @endif
            </div>
        </header>

        <main id="bd-main" class="min-h-0 flex-1 overflow-y-auto">
            {{-- Form / list pages pass a narrower centred column:
                 @extends('layouts.staff', ['width' => 'max-w-xl']) --}}
            <div class="mx-auto w-full {{ $width ?? 'max-w-6xl' }} px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @foreach ($flashes as $key => [$tone, $paths])
                    @if (session($key))
                        <div role="{{ $key === 'error' ? 'alert' : 'status' }}" class="bd-alert {{ $tone }} mb-5">
                            <svg class="mt-0.5 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths !!}</svg>
                            <span>{{ session($key) }}</span>
                        </div>
                    @endif
                @endforeach

                @yield('content')
            </div>
        </main>
    </div>
</div>

<script>
// ── Sidebar — same behaviour as chat/index: open by default on desktop
// (choice remembered per browser), closed on mobile; the rail "peeks" the
// full sidebar while hovering its toggle; Escape / backdrop close it.
(function () {
    var app = document.getElementById('bd-app');
    var sidebar = document.getElementById('bd-sidebar');
    var desktop = window.matchMedia('(min-width: 768px)');
    var canHover = window.matchMedia('(hover: hover)');
    var KEY = 'bd-staff-sidebar';
    var leaveTimer;
    function set(open) {
        app.dataset.sidebar = open ? 'open' : 'closed';
        if (desktop.matches) { try { localStorage.setItem(KEY, app.dataset.sidebar); } catch (e) {} }
    }
    function initial() {
        if (!desktop.matches) return 'closed';
        try { return localStorage.getItem(KEY) || 'open'; } catch (e) { return 'open'; }
    }
    app.dataset.sidebar = initial();
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () { set(app.dataset.sidebar !== 'open'); });
    });
    sidebar.querySelector('[data-sidebar-toggle]').addEventListener('mouseenter', function () {
        if (desktop.matches && canHover.matches && app.dataset.sidebar === 'closed') app.dataset.sidebar = 'peek';
    });
    sidebar.addEventListener('mouseenter', function () { clearTimeout(leaveTimer); });
    sidebar.addEventListener('mouseleave', function () {
        if (app.dataset.sidebar !== 'peek') return;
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

// ── Theme picker (account menu) ↔ partials/theme-init (applies instantly, per browser)
(function () {
    var choices = document.querySelectorAll('[data-theme-choice]');
    function mark() {
        choices.forEach(function (b) { b.setAttribute('aria-checked', b.dataset.themeChoice === window.bdTheme()); });
    }
    choices.forEach(function (b) {
        b.addEventListener('click', function () { window.bdSetTheme(b.dataset.themeChoice); mark(); });
    });
    mark();
})();

// ── Account menu: toggle, close on outside click / Escape
(function () {
    var btn = document.getElementById('bd-account-btn');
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

// ── Developer EN/ID toggle: reload with ?lang= (other query params kept)
(function () {
    var toggle = document.getElementById('admin-lang-toggle');
    if (!toggle) return;
    toggle.addEventListener('click', function () {
        var url = new URL(window.location.href);
        url.searchParams.set('lang', toggle.dataset.next);
        window.location.href = url.toString();
    });
})();
</script>
@stack('scripts')
</body>
</html>
