<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    {{-- Tailwind page (like home.blade.php): layouts/head is NOT included —
         its design-system.css reset would override Tailwind's spacing
         utilities. The language bits it provides are repeated below. --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Bantu Desa</title>
    <meta name="theme-color" content="#1A4731">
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
<body class="min-h-dvh bg-[#F0F4F1] text-[#0F1A12] antialiased">

@php
    $locale   = app()->getLocale();
    // EN/ID sliding pill — same component as home.blade.php
    $pill     = 'group/lang relative grid grid-cols-2 rounded-full border border-gray-200 bg-gray-50 p-0.5';
    $pillKnob = 'pointer-events-none absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-full bg-[#1A4731] transition-all duration-200 group-has-[.lang-id.active]/lang:translate-x-full';
    $pillBtn  = "relative z-10 rounded-full px-2.5 py-0.5 text-xs font-medium text-[#4A5E50] transition-all duration-200 before:absolute before:inset-x-0 before:-inset-y-3 before:content-[''] hover:text-[#1A4731] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B] [&.active]:text-white [&.active]:hover:text-white";
    $input    = 'h-10 w-full rounded-[7px] border bg-gray-50 text-sm text-gray-900 placeholder:text-[13px] placeholder:text-gray-400 outline-none transition focus:border-[#1A4731]/40 focus:bg-white focus:ring-4 focus:ring-[#1A4731]/8';
    $focus    = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
@endphp

{{-- Card: 8px white padding frames the dark panel (top/left/bottom on
     desktop); the form panel sits flush against it. Below 800px only the
     form panel shows. --}}
<main class="flex min-h-dvh items-center justify-center py-4 min-[800px]:py-14">
    <div class="mx-auto grid w-[min(1000px,calc(100%-32px))] grid-cols-1 rounded-[22px] bg-white p-2 shadow-[0_25px_60px_rgba(0,0,0,0.12)] min-[800px]:min-h-[600px] min-[800px]:grid-cols-[47%_1fr]">

        {{-- ── Left: brand panel (decorative, desktop only — hidden below 800px) ──
             Background layers: dot grid → centre glow → #0F2A1D base. --}}
        <aside aria-hidden="true"
               class="hidden h-full min-h-[584px] w-full flex-col justify-between rounded-2xl px-[38px] py-9 text-[#0F1A12] min-[800px]:flex"
               style="background: radial-gradient(circle, rgba(26,71,49,0.06) 1px, transparent 1px) 0 0 / 20px 20px, #E8F0EA;">

            <div class="flex items-center gap-2">
                @include('partials.bantu-mark', ['size' => 28, 'color' => '#1A4731', 'cut' => '#E8F0EA'])
                <span class="text-sm font-semibold text-[#1A4731]">Bantu Desa</span>
            </div>

            {{-- Two static cards, the second offset lower-right with a gap --}}
            <div class="flex flex-1 flex-col justify-center py-8">
                <div class="relative max-w-[280px] rounded-2xl border border-[#1A4731]/10 bg-white p-4 shadow-sm">
                    <div class="mb-3 flex items-center gap-2">
                        <div class="flex size-6 items-center justify-center rounded-full bg-[#1A4731] text-[11px] font-bold text-white">S</div>
                        <span class="text-[13px] font-bold">Sari</span>
                        <span class="flex items-center gap-1 text-[11px] text-[#4A5E50]">· <x-t en="Online" id="Aktif" /> <span class="size-1.5 rounded-full bg-[#1A4731]"></span></span>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <div class="ml-auto rounded-full bg-[#1A4731] px-3 py-1.5 text-xs whitespace-nowrap text-white"><x-t en="No running water" id="Air tidak mengalir" /></div>
                        <div class="mr-auto rounded-full bg-[#E8F0EA] px-3 py-1.5 text-xs whitespace-nowrap text-[#0F1A12]"><x-t en="I'll file a report for you" id="Saya bantu buatkan laporan" /></div>
                    </div>
                </div>

                <div class="relative z-10 mt-5 ml-20 max-w-[280px] rounded-2xl border border-l-4 border-[#1A4731]/10 border-l-amber-400 bg-white p-4 shadow-sm">
                    <div class="mb-2.5 flex items-center gap-2 text-[13px] font-bold">
                        <span class="text-[#4A5E50]">#BD-024</span> ·
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800"><i class="size-1.5 rounded-full bg-amber-400"></i><x-t en="In Progress" id="Dalam Proses" /></span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[11px] text-[#4A5E50]">
                        <span class="inline-flex items-center gap-1"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#1A4731" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg><x-t en="Technician scheduled" id="Teknisi dijadwalkan" /></span>
                        <span>·</span>
                        <span>⭐ <x-t en="Awaiting your rating" id="Tunggu penilaian" /></span>
                    </div>
                </div>
            </div>

            <div>
                <p class="text-[clamp(26px,3vw,36px)] leading-tight font-bold tracking-[-0.02em] text-[#0F1A12]"><x-t en="Report your village problem." id="Laporkan masalah desa Anda." /></p>
                <p class="mt-2 max-w-[300px] text-[12.5px] text-[#4A5E50]"><x-t en="We make sure it gets handled." id="Kami pastikan tertangani." /></p>
            </div>
        </aside>

        {{-- ── Right: form ── --}}
        <section class="flex flex-col px-6 py-10">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('home') }}" class="-ml-1 inline-flex items-center gap-1 rounded-lg px-1 py-3 text-xs text-gray-400 transition-colors hover:text-gray-700 {{ $focus }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                    <x-t en="Home" id="Beranda" />
                </a>
                <div role="group" aria-label="Language selector" class="{{ $pill }}">
                    <span class="{{ $pillKnob }}" aria-hidden="true"></span>
                    <button type="button" data-lang-toggle="en" aria-label="Switch to English" class="{{ $pillBtn }} {{ $locale === 'en' ? 'active' : '' }}">EN</button>
                    <button type="button" data-lang-toggle="id" aria-label="Switch to Indonesian" class="{{ $pillBtn }} lang-id {{ $locale === 'id' ? 'active' : '' }}">ID</button>
                </div>
            </div>

            <div class="flex flex-1 items-center justify-center pt-8">
                {{-- Column gap 16px; heading block adds 16px more below it,
                     chat link pulls up to 12px, register pushes down to 24px --}}
                <div class="flex w-full max-w-[300px] flex-col gap-4">
                    <div class="mb-4">
                        <x-t tag="h1" class="text-2xl font-bold tracking-[-0.02em] text-gray-900" en="Welcome back" id="Selamat Datang" />
                        <x-t tag="p" class="mt-1 text-[13px] text-gray-400" en="Log in to send and track your reports." id="Masuk untuk kirim dan pantau laporan Anda." />
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="rounded-[7px] bg-red-50 px-3.5 py-2.5 text-sm text-red-700">{{ $errors->first() }}</div>
                    @endif
                    @if (session('success'))
                        <div role="status" class="rounded-[7px] bg-green-50 px-3.5 py-2.5 text-sm text-green-800">@include('partials.flash-text', ['msg' => session('success')])</div>
                    @endif

                    {{-- Field stays `credential`: AuthController accepts phone OR email.
                         Fields 16px apart; remember row and button get +8px each (24px). --}}
                    <form method="POST" action="{{ route('login') }}" novalidate class="flex flex-col gap-4">
                        @csrf
                        <div>
                            <x-t tag="label" for="credential" class="mb-1.5 block text-[13px] font-medium text-gray-700" en="Phone No. or Email" id="No. Telefon atau Email" />
                            <input type="text" id="credential" name="credential" autocapitalize="none" spellcheck="false"
                                   value="{{ old('credential') }}" placeholder="08xxx / xxx@gmail.com"
                                   autocomplete="username" autofocus required
                                   @error('credential') aria-invalid="true" @enderror
                                   class="{{ $input }} px-3.5 {{ $errors->has('credential') ? 'border-red-200 bg-red-50/40' : 'border-gray-200' }}">
                        </div>

                        <div>
                            <x-t tag="label" for="password" class="mb-1.5 block text-[13px] font-medium text-gray-700" en="Password" id="Kata sandi" />
                            <div class="relative">
                                <input type="password" id="password" name="password" placeholder="••••••••"
                                       autocomplete="current-password" required
                                       @error('password') aria-invalid="true" @enderror
                                       class="{{ $input }} pr-11 pl-3.5 {{ $errors->has('password') ? 'border-red-200 bg-red-50/40' : 'border-gray-200' }}">
                                <button type="button" id="pw-toggle" aria-controls="password" aria-pressed="false" aria-label="Tampilkan kata sandi"
                                        class="absolute top-0 right-0 flex size-10 items-center justify-center rounded-[7px] text-gray-400 transition-colors hover:text-gray-700 {{ $focus }}">
                                    <svg id="pw-eye" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg id="pw-eye-off" class="hidden" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="-mt-2 flex items-center justify-between gap-3">
                            {{-- Round checkbox: native input is sr-only (still focusable /
                                 submitted); the circle reacts via peer-checked. The tick
                                 is a child of the circle, so it shows via [&>svg]. --}}
                            <label for="remember" class="flex cursor-pointer items-center gap-1.5 py-1">
                                <input type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }} class="peer sr-only">
                                <span class="flex size-3.5 items-center justify-center rounded-full border-[1.5px] border-gray-300 transition-all peer-checked:border-[#1A4731] peer-checked:bg-[#1A4731] peer-focus-visible:ring-2 peer-focus-visible:ring-[#2A6B4B] peer-focus-visible:ring-offset-2 peer-checked:[&>svg]:block">
                                    <svg class="hidden size-2 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <x-t class="text-[11px] text-gray-500" en="Remember me" id="Ingat saya" />
                            </label>
                            <a href="{{ route('password.forgot') }}" class="py-1 text-[11px] font-semibold text-[#1A4731] transition-colors hover:text-[#2A6B4B] hover:underline {{ $focus }}"><x-t en="Forgot password?" id="Lupa kata sandi?" /></a>
                        </div>

                        @include('partials.turnstile')

                        <button type="submit" class="h-10 w-full rounded-[7px] bg-[#1A4731] text-sm font-semibold text-white transition-colors hover:bg-[#2A6B4B] active:bg-[#0F2A1D] {{ $focus }}">
                            <x-t en="Log In" id="Masuk" />
                        </button>

                        {{-- Terms pages don't exist yet — inert placeholder links --}}
                        <p class="-mt-2 text-center text-[10px] leading-snug text-gray-400">
                            <x-t en="By logging in, you agree to our" id="Dengan masuk, Anda menyetujui" />
                            <a href="#" aria-disabled="true" onclick="return false" class="cursor-not-allowed underline opacity-80"><x-t en="Terms" id="Syarat" /></a>
                            &amp;
                            <a href="#" aria-disabled="true" onclick="return false" class="cursor-not-allowed underline opacity-80"><x-t en="Privacy Policy" id="Kebijakan Privasi" /></a>.
                        </p>
                    </form>

                    <div class="flex items-center gap-3 text-[11px] text-gray-400">
                        <span class="h-px flex-1 bg-gray-200"></span>
                        <x-t en="or" id="atau" />
                        <span class="h-px flex-1 bg-gray-200"></span>
                    </div>

                    <p class="-mt-2 text-center text-xs text-gray-400">
                        <a href="{{ route('chat.index') }}" class="inline-flex items-center gap-1.5 py-1 font-medium text-gray-600 transition-colors hover:text-[#1A4731] {{ $focus }}">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <x-t en="Chat with Sari without an account" id="Chat dengan Sari tanpa akun" />
                        </a>
                    </p>

                    <p class="mt-2 text-center text-xs text-gray-400">
                        <x-t en="Don't have an account?" id="Belum punya akun?" />
                        <a href="{{ route('register') }}" class="inline-block py-1 font-medium text-gray-600 underline underline-offset-2 transition-colors hover:text-[#1A4731] {{ $focus }}"><x-t en="Register" id="Daftar" /></a>
                    </p>
                </div>
            </div>
        </section>
    </div>
</main>

<script>
    // Password show/hide
    (function () {
        var btn = document.getElementById('pw-toggle');
        var input = document.getElementById('password');
        var eye = document.getElementById('pw-eye');
        var eyeOff = document.getElementById('pw-eye-off');
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eye.classList.toggle('hidden', show);
            eyeOff.classList.toggle('hidden', !show);
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    })();
</script>
</body>
</html>
