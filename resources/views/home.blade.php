<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth scroll-pt-[76px] motion-reduce:scroll-auto">
<head>
    {{-- Tailwind page: layouts/head is NOT included — its design-system.css
         reset (* { margin:0; padding:0 }) is unlayered and would override
         every Tailwind spacing utility. The language bits it provides are
         repeated below unchanged (csrf + app-locale metas, anti-flash guard,
         lang.js + lang-sync.js). --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bantu Desa | Sistem Aduan Pintar Desa Punggul</title>
    <meta name="description" content="Laporkan masalah desa Anda dengan mudah. Didukung AI, Bantu Desa memastikan setiap laporan ditangani tepat waktu.">
    <meta property="og:title" content="Bantu Desa | Sistem Aduan Pintar">
    <meta property="og:description" content="Laporkan masalah desa Anda dengan mudah. Didukung AI.">
    <meta property="og:type" content="website">

    <meta name="theme-color" content="#1A4731">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Desa Punggul">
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
        @keyframes bd-bob { 0%, 100% { translate: 0 0; } 50% { translate: 0 -10px; } }
    </style>
    <script>
        document.documentElement.classList.add('lang-pending');
        setTimeout(function () { document.documentElement.classList.remove('lang-pending'); }, 1500);
    </script>
    <script src="{{ asset('js/lang.js') }}" defer></script>
    <script src="{{ asset('js/lang-sync.js') }}" defer></script>
</head>
<body class="bg-white text-[#0F1A12] antialiased">

@php
    $btn      = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full border-[1.5px] font-semibold transition duration-200 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
    $btnFill  = $btn.' border-transparent bg-[#1A4731] text-white hover:bg-[#2A6B4B] hover:shadow-[0_6px_18px_rgba(26,71,49,0.22)]';
    $btnGhost = $btn.' border-[#1A4731]/25 bg-transparent text-[#1A4731] hover:border-[#1A4731] hover:bg-[#1A4731]/[0.04]';
    $navLink  = 'rounded-full px-2.5 py-2 text-[13px] lg:px-3.5 lg:text-sm font-medium text-[#4A5E50] transition-colors hover:bg-[#E8F0EA] hover:text-[#1A4731] focus-visible:outline-2 focus-visible:outline-[#2A6B4B]';
    $mLink    = 'block w-full rounded-xl px-4 py-3 text-[15px] font-medium text-[#0F1A12] transition-colors hover:bg-[#E8F0EA] hover:text-[#1A4731] focus-visible:outline-2 focus-visible:outline-[#2A6B4B]';
    // EN/ID sliding pill. lang.js toggles .active on the buttons; the
    // green knob slides under whichever one is active (:has on the pill).
    // Each button's ::before stretches the tap area to 44px tall.
    $pill     = 'group/lang relative grid grid-cols-2 rounded-full border border-gray-200 bg-gray-50 p-0.5';
    $pillKnob = 'pointer-events-none absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-full bg-[#1A4731] transition-all duration-200 group-has-[.lang-id.active]/lang:translate-x-full';
    $pillBtn  = "relative z-10 rounded-full px-3 py-1 text-sm font-medium text-[#4A5E50] transition-all duration-200 before:absolute before:inset-x-0 before:-inset-y-2 before:content-[''] hover:text-[#1A4731] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B] [&.active]:text-white [&.active]:hover:text-white";
    $locale   = app()->getLocale();
@endphp

{{-- ── 1. Navbar ──
     Mobile (< md): logo + Tanya Sari + hamburger; everything else lives in the
     #bd-menu dropdown. Desktop (md+): 3 columns — logo · links · lang +
     actions. From lg the left/right columns share one fixed width so the
     links sit at the true centre; md–lg is too narrow for that, so there
     the links centre in the space between logo and actions. --}}
<nav id="bd-nav" aria-label="Main" class="group sticky top-0 z-50 border-b border-gray-100 bg-white/80 backdrop-blur-md">
    <div class="mx-auto flex h-[68px] max-w-[1160px] items-center gap-1.5 px-3 min-[360px]:gap-2 min-[360px]:px-4 sm:gap-3 sm:px-6 md:gap-2 lg:gap-3">
        {{-- Left --}}
        <div class="flex min-w-0 flex-1 items-center md:flex-none lg:w-[320px]">
            <a href="{{ route('home') }}" aria-label="Bantu Desa" class="flex items-center gap-2 rounded-lg min-[360px]:gap-2.5 focus-visible:outline-2 focus-visible:outline-[#2A6B4B]">
                <span class="shrink-0 [&>svg]:size-8 min-[360px]:[&>svg]:size-[38px]">@include('partials.bantu-mark', ['size' => 38])</span>
                <span class="text-base min-[360px]:text-[19px] leading-none font-extrabold whitespace-nowrap tracking-[-0.02em] text-[#1A4731]">Bantu<span class="font-medium"> Desa</span></span>
            </a>
        </div>

        {{-- Center (desktop) --}}
        <div class="hidden flex-1 justify-center gap-1 md:flex">
            <a href="#tentang" class="{{ $navLink }}"><x-t en="About" id="Tentang" /></a>
            <a href="#fitur" class="{{ $navLink }}"><x-t en="Features" id="Fitur" /></a>
            <a href="#cara-guna" class="{{ $navLink }}"><x-t en="How It Works" id="Cara Kerja" /></a>
        </div>

        {{-- Right (desktop) --}}
        <div class="hidden shrink-0 items-center justify-end gap-1.5 md:flex lg:w-[320px] lg:gap-2">
            {{-- Same data-lang-toggle hooks as partials/lang-toggle — lang.js /
                 lang-sync.js handle the switch and toggle .active on every copy. --}}
            <div role="group" aria-label="Language selector" class="{{ $pill }}">
                <span class="{{ $pillKnob }}" aria-hidden="true"></span>
                <button type="button" data-lang-toggle="en" aria-label="Switch to English" class="{{ $pillBtn }} {{ $locale === 'en' ? 'active' : '' }}">EN</button>
                <button type="button" data-lang-toggle="id" aria-label="Switch to Indonesian" class="{{ $pillBtn }} lang-id {{ $locale === 'id' ? 'active' : '' }}">ID</button>
            </div>
            @auth
                <a href="{{ route('chat.index') }}" class="{{ $btnGhost }} px-3 py-2.5 text-[13px] lg:px-4 lg:text-sm"><x-t en="Go to Chat" id="Ke Obrolan" /></a>
            @else
                <a href="{{ route('login') }}" class="{{ $btnGhost }} px-3 py-2.5 text-[13px] lg:px-4 lg:text-sm"><x-t en="Login" id="Masuk" /></a>
            @endauth
            <a href="{{ route('chat.index') }}" class="{{ $btnFill }} px-3 py-2.5 text-[13px] lg:px-4 lg:text-sm"><x-t en="Ask Sari" id="Tanya Sari" /></a>
        </div>

        {{-- Mobile: primary CTA stays visible next to the hamburger --}}
        <a href="{{ route('chat.index') }}" class="{{ $btnFill }} shrink-0 px-3 py-2 text-sm max-[359px]:px-2.5 max-[359px]:text-[13px] md:hidden"><x-t en="Ask Sari" id="Tanya Sari" /></a>
        <button type="button" id="bd-burger" aria-label="Menu" aria-expanded="false" aria-controls="bd-menu"
                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-white text-[#1A4731] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B] md:hidden">
            <svg class="group-[.open]:hidden" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg class="hidden group-[.open]:block" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    {{-- Mobile dropdown --}}
    <div id="bd-menu" class="absolute inset-x-0 top-full hidden max-h-[calc(100dvh-68px)] flex-col overflow-y-auto border-b border-gray-100 bg-white px-4 pt-3 pb-5 shadow-[0_8px_24px_rgba(15,26,18,0.08)] group-[.open]:flex md:!hidden">
        <a href="#tentang" class="{{ $mLink }}"><x-t en="About" id="Tentang" /></a>
        <a href="#fitur" class="{{ $mLink }}"><x-t en="Features" id="Fitur" /></a>
        <a href="#cara-guna" class="{{ $mLink }}"><x-t en="How It Works" id="Cara Kerja" /></a>

        <hr class="my-3 border-gray-100">

        <div role="group" aria-label="Language selector" class="{{ $pill }} mx-auto mb-4">
            <span class="{{ $pillKnob }}" aria-hidden="true"></span>
            <button type="button" data-lang-toggle="en" aria-label="Switch to English" class="{{ $pillBtn }} {{ $locale === 'en' ? 'active' : '' }}">EN</button>
            <button type="button" data-lang-toggle="id" aria-label="Switch to Indonesian" class="{{ $pillBtn }} lang-id {{ $locale === 'id' ? 'active' : '' }}">ID</button>
        </div>
        @auth
            <a href="{{ route('chat.index') }}" class="{{ $btnGhost }} w-full py-3 text-[15px]"><x-t en="Go to Chat" id="Ke Obrolan" /></a>
        @else
            <a href="{{ route('login') }}" class="{{ $btnGhost }} w-full py-3 text-[15px]"><x-t en="Login" id="Masuk" /></a>
        @endauth
    </div>
</nav>

<main>

{{-- ── 2. Hero ── --}}
<header class="relative overflow-hidden bg-[linear-gradient(to_bottom,transparent_55%,#fff_100%),linear-gradient(115deg,#F7F5F0_0%,#F3F4EE_45%,#E8F0EA_100%)] pt-14 pb-12 sm:pt-[88px] sm:pb-20 xl:pb-[104px]">
    <div class="mx-auto max-w-[1160px] px-4 sm:px-6">
        <div class="relative z-10 mx-auto max-w-[760px] text-center">
            <div class="mb-7 inline-flex items-center gap-2.5 rounded-full border border-[#1A4731]/10 bg-white/75 px-4 py-[7px] text-[13px] font-semibold text-[#2A6B4B]">
                <i class="size-1.5 rounded-full bg-[#2A6B4B] opacity-70"></i>
                <x-t en="Desa Punggul Smart Complaint System" id="Sistem Pengaduan Pintar Desa Punggul" />
                <i class="size-1.5 rounded-full bg-[#2A6B4B] opacity-70"></i>
            </div>
            <h1 class="isolate mb-[22px] text-[clamp(38px,6.4vw,68px)] leading-[1.06] font-extrabold tracking-[-0.035em] text-[#0F1A12]">
                <x-t class="block" en="Village problem?" id="Masalah desa?" />
                <span class="block"><span class="relative text-[#1A4731] after:absolute after:-inset-x-0.5 after:bottom-[0.06em] after:-z-10 after:h-[0.2em] after:rounded after:bg-[#2A6B4B]/15 after:content-['']">Sari</span> <x-t en="is here to help." id="siap membantu." /></span>
            </h1>
            <x-t tag="p" class="mx-auto mb-[34px] max-w-[540px] text-[clamp(16px,2vw,18px)] leading-[1.65] text-[#4A5E50]"
                 en="Report problems, track their status, and get them resolved faster with the help of AI."
                 id="Laporkan masalah, pantau statusnya, dan dapatkan penyelesaian lebih cepat dengan bantuan AI." />
            <div class="mx-auto flex max-w-[320px] flex-col items-stretch gap-3 sm:max-w-none sm:flex-row sm:flex-wrap sm:justify-center">
                <a href="{{ route('chat.index') }}" class="{{ $btnFill }} px-[26px] py-3.5 text-[15px]"><x-t en="Try Sari Now" id="Coba Sari Sekarang" /></a>
                <a href="#cara-guna" class="{{ $btnGhost }} px-[26px] py-3.5 text-[15px]"><x-t en="See How It Works" id="Lihat Cara Kerja" /></a>
            </div>
        </div>

        {{-- Floating UI previews (decorative). Outer div bobs, inner card
             tilts + lifts on hover (separate elements so the bob and the
             hover translate don't overwrite each other). --}}
        <div aria-hidden="true" class="mt-12 flex flex-col items-center gap-4 sm:flex-row sm:flex-wrap sm:items-start sm:justify-center sm:gap-8 xl:mt-0">
            <div class="w-full max-w-[300px] animate-[bd-bob_6s_ease-in-out_infinite] motion-reduce:animate-none sm:w-[250px] xl:absolute xl:top-[120px] xl:left-[max(24px,calc(50%-600px))]">
                <div class="-rotate-[1.5deg] rounded-[18px] border border-[#E1E9E3] bg-white px-4 py-3.5 text-left shadow-xl shadow-green-900/10 transition-transform duration-300 hover:-translate-y-1 sm:-rotate-3">
                    <div class="mb-2.5 flex items-center gap-2">
                        <div class="flex size-7 items-center justify-center rounded-full bg-[#1A4731] text-xs font-bold text-white">S</div>
                        <div>
                            <div class="text-[13px] leading-tight font-bold text-[#0F1A12]">Sari</div>
                            <div class="flex items-center gap-[5px] text-[11px] text-[#4A5E50]"><span class="size-1.5 rounded-full bg-[#3D8B62]"></span><x-t en="Online" id="Aktif" /></div>
                        </div>
                    </div>
                    <x-t tag="div" class="rounded-[4px_14px_14px_14px] bg-[#E8F0EA] px-3 py-[9px] text-[13px] leading-normal text-[#0F1A12]"
                         en="Hello! I'm Sari. What can I help you with today?"
                         id="Halo! Saya Sari. Ada yang bisa saya bantu hari ini?" />
                    <div class="mt-2 flex gap-1 pl-1">
                        <span class="size-[5px] rounded-full bg-[#2A6B4B] opacity-35"></span>
                        <span class="size-[5px] rounded-full bg-[#2A6B4B] opacity-35"></span>
                        <span class="size-[5px] rounded-full bg-[#2A6B4B] opacity-35"></span>
                    </div>
                </div>
            </div>

            <div class="w-full max-w-[300px] animate-[bd-bob_6s_ease-in-out_-3s_infinite] motion-reduce:animate-none sm:mt-10 sm:w-[240px] xl:absolute xl:top-[250px] xl:right-[max(24px,calc(50%-600px))] xl:mt-0">
                <div class="rotate-[1.5deg] rounded-[18px] border border-[#E1E9E3] bg-white px-4 py-3.5 text-left shadow-xl shadow-green-900/10 transition-transform duration-300 hover:-translate-y-1 sm:rotate-3">
                    <div class="mb-1 text-[11px] font-semibold tracking-[0.04em] text-[#4A5E50]"><x-t en="REPORT" id="LAPORAN" /> #BD-001</div>
                    <x-t tag="div" class="mb-2.5 text-[13.5px] font-bold text-[#0F1A12]" en="Street light out — Banjar Punggul" id="Lampu jalan mati — Banjar Punggul" />
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FDF3DC] px-2.5 py-1 text-xs font-semibold text-[#8A5A00]"><i class="size-1.5 rounded-full bg-[#C8961E]"></i><x-t en="In Progress" id="Dalam Proses" /></span>
                    <div class="mt-3 h-[5px] overflow-hidden rounded-full bg-[#E8F0EA]"><span class="block h-full w-3/5 rounded-full bg-[#2A6B4B]"></span></div>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- ── 3. About ── --}}
<section id="tentang" class="py-16 sm:py-24">
    <div class="mx-auto max-w-[760px] px-4 text-center sm:px-6">
        <x-t class="mb-3 block text-[13px] font-bold tracking-[0.12em] text-[#2A6B4B] uppercase" en="About" id="Tentang" />
        <x-t tag="h2" class="mb-5 text-[clamp(28px,4vw,40px)] leading-[1.15] font-extrabold tracking-[-0.025em] text-[#0F1A12]" en="What is Bantu Desa?" id="Apa itu Bantu Desa?" />
        <x-t tag="p" class="text-[17px] leading-[1.75] text-[#4A5E50]"
             en="Bantu Desa is a smart complaint system for the residents of Desa Punggul. Powered by AI, it helps residents report problems easily and makes sure every report is handled on time by the village."
             id="Bantu Desa adalah sistem aduan pintar untuk warga Desa Punggul. Didukung AI, sistem ini membantu warga melaporkan masalah dengan mudah dan memastikan laporan ditangani tepat waktu oleh pihak desa." />
    </div>
</section>

{{-- ── 4. Features ── --}}
<section id="fitur" class="bg-[#F7F5F0] py-16 sm:py-24">
    <div class="mx-auto max-w-[1160px] px-4 sm:px-6">
        <x-t class="mb-3 block text-center text-[13px] font-bold tracking-[0.12em] text-[#2A6B4B] uppercase" en="Features" id="Fitur" />
        <x-t tag="h2" class="mb-3.5 text-center text-[clamp(28px,4vw,40px)] leading-[1.15] font-extrabold tracking-[-0.025em] text-[#0F1A12]" en="Everything you need to be heard" id="Semua yang Anda perlukan untuk didengar" />
        <x-t tag="p" class="mx-auto mb-10 max-w-[560px] text-center text-base leading-[1.65] text-[#4A5E50] sm:mb-14"
             en="From the first message to the final fix, Bantu Desa keeps villagers and village staff connected."
             id="Dari pesan pertama hingga masalah selesai, Bantu Desa menghubungkan warga dan perangkat desa." />
        @php $card = 'rounded-[18px] border border-[#E1E9E3] bg-white px-7 py-8 shadow-[0_1px_2px_rgba(15,26,18,0.04),0_8px_24px_rgba(15,26,18,0.06)] transition-all duration-300 hover:-translate-y-2 hover:shadow-lg'; @endphp
        <div class="mx-auto grid max-w-[520px] grid-cols-1 gap-6 md:max-w-none md:grid-cols-3">
            <article class="{{ $card }}">
                <div class="mb-5 inline-flex rounded-full bg-green-50 p-3" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1A4731" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <x-t tag="h3" class="mb-2.5 text-lg font-bold text-[#0F1A12]" en="Smart Chatbot" id="Chatbot Pintar" />
                <x-t tag="p" class="text-[14.5px] leading-[1.65] text-[#4A5E50]"
                     en="Sari understands your complaint in Indonesian or English and helps you report problems with ease."
                     id="Sari memahami pengaduan Anda dalam Bahasa Indonesia maupun Inggris dan membantu Anda melaporkan masalah dengan mudah." />
            </article>
            <article class="{{ $card }}">
                <div class="mb-5 inline-flex rounded-full bg-green-50 p-3" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1A4731" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2z"/></svg>
                </div>
                <x-t tag="h3" class="mb-2.5 text-lg font-bold text-[#0F1A12]" en="Automatic Tickets" id="Tiket Otomatis" />
                <x-t tag="p" class="text-[14.5px] leading-[1.65] text-[#4A5E50]"
                     en="Every complaint becomes a ticket and is sent straight to the department responsible."
                     id="Setiap pengaduan dibuat menjadi tiket dan dikirim langsung ke bagian yang bertanggung jawab." />
            </article>
            <article class="{{ $card }}">
                <div class="mb-5 inline-flex rounded-full bg-green-50 p-3" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1A4731" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </div>
                <x-t tag="h3" class="mb-2.5 text-lg font-bold text-[#0F1A12]" en="Status Tracking" id="Pantau Status" />
                <x-t tag="p" class="text-[14.5px] leading-[1.65] text-[#4A5E50]"
                     en="Check the status of your report at any time using your phone number."
                     id="Cek status laporan Anda kapan saja menggunakan nomor telepon Anda." />
            </article>
        </div>
    </div>
</section>

{{-- ── 5. How it works ── --}}
<section id="cara-guna" class="py-16 sm:py-24">
    <div class="mx-auto max-w-[1160px] px-4 sm:px-6">
        <x-t class="mb-3 block text-center text-[13px] font-bold tracking-[0.12em] text-[#2A6B4B] uppercase" en="How It Works" id="Cara Kerja" />
        <x-t tag="h2" class="mb-3.5 text-center text-[clamp(28px,4vw,40px)] leading-[1.15] font-extrabold tracking-[-0.025em] text-[#0F1A12]" en="Three simple steps" id="Tiga langkah mudah" />
        <x-t tag="p" class="mx-auto mb-10 max-w-[560px] text-center text-base leading-[1.65] text-[#4A5E50] sm:mb-14"
             en="No forms to figure out — just tell Sari what's wrong."
             id="Tidak perlu formulir yang rumit — cukup ceritakan masalah Anda kepada Sari." />
        @php
            $steps = [
                ['Tell Sari', 'Ceritakan kepada Sari', 'Open the chatbot and describe your problem in everyday language.', 'Buka chatbot dan jelaskan masalah Anda dengan bahasa sehari-hari.'],
                ['Ticket Created', 'Tiket Dibuat', 'Our system automatically categorises your complaint and sends it to the right people.', 'Sistem kami secara otomatis mengkategorikan dan mengirim pengaduan ke pihak yang tepat.'],
                ['Problem Solved', 'Masalah Selesai', 'Village staff will contact you and resolve the problem within the set time.', 'Perangkat desa akan menghubungi Anda dan menyelesaikan masalah dalam waktu yang ditetapkan.'],
            ];
        @endphp
        {{-- Dashed connector: vertical on mobile, horizontal on desktop.
             #bd-steps-track overlays it: a solid fill + travelling dot driven
             by --p (0 → 1) from the script below; each step's number swaps
             to a ✓ via data-done on its <li>. --}}
        <ol id="bd-steps" class="relative mx-auto grid max-w-[460px] grid-cols-1 gap-9 before:absolute before:top-7 before:h-[var(--len,calc(100%-56px))] before:left-7 before:border-l-2 before:border-dashed before:border-[#1A4731]/25 before:content-[''] md:max-w-none md:grid-cols-3 md:gap-8 md:before:right-[16.66%] md:before:h-0 md:before:left-[16.66%] md:before:border-t-2 md:before:border-l-0">
            <div id="bd-steps-track" aria-hidden="true" style="--p:0"
                 class="pointer-events-none absolute top-7 left-7 h-[var(--len,calc(100%-56px))] md:right-[16.66%] md:left-[16.66%] md:h-0">
                <div data-fill class="absolute top-0 left-0 w-0.5 -translate-x-1/2 rounded-full bg-[#1A4731] transition-[height,width] duration-[1200ms] ease-in-out h-[calc(var(--p)*100%)] md:h-0.5 md:w-[calc(var(--p)*100%)] md:translate-x-0 md:-translate-y-1/2"></div>
                <div data-dot class="absolute left-0 size-3.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-[#1A4731] opacity-0 shadow-[0_0_0_5px_rgba(26,71,49,0.18)] transition-[top,left,opacity] duration-[1200ms] ease-in-out top-[calc(var(--p)*100%)] md:top-0 md:left-[calc(var(--p)*100%)]"></div>
            </div>
            @foreach ($steps as $i => [$enTitle, $idTitle, $enBody, $idBody])
                <li data-step class="group relative grid grid-cols-[56px_1fr] gap-x-5 text-left md:block md:px-2 md:text-center">
                    <div class="relative z-10 row-span-2 flex size-14 items-center justify-center rounded-full bg-[#1A4731] text-xl font-extrabold text-white shadow-[0_0_0_8px_#fff,0_8px_20px_rgba(26,71,49,0.25)] transition-transform duration-300 group-data-[done]:scale-105 md:mx-auto md:mb-[22px]">
                        <span class="transition-all duration-300 group-data-[done]:scale-50 group-data-[done]:opacity-0">{{ $i + 1 }}</span>
                        <svg class="absolute scale-50 opacity-0 transition-all duration-300 group-data-[done]:scale-100 group-data-[done]:opacity-100" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <x-t tag="h3" class="mt-1 mb-2 text-lg font-bold text-[#0F1A12] md:mt-0" :en="$enTitle" :id="$idTitle" />
                    <x-t tag="p" class="text-[14.5px] leading-[1.65] text-[#4A5E50] md:mx-auto md:max-w-[300px]" :en="$enBody" :id="$idBody" />
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ── 6. CTA banner ── --}}
<section class="relative overflow-hidden bg-[#1A4731] py-[88px] text-center text-white before:pointer-events-none before:absolute before:-top-[260px] before:-left-[140px] before:size-[520px] before:rounded-full before:bg-[radial-gradient(circle,rgba(255,255,255,0.08)_0%,transparent_70%)] before:content-[''] after:pointer-events-none after:absolute after:-right-[120px] after:-bottom-[240px] after:size-[460px] after:rounded-full after:bg-[radial-gradient(circle,rgba(255,255,255,0.08)_0%,transparent_70%)] after:content-['']">
    <div class="relative mx-auto max-w-[1160px] px-4 sm:px-6">
        <x-t tag="h2" class="mb-3.5 text-[clamp(28px,4vw,42px)] leading-[1.15] font-extrabold tracking-[-0.025em]" en="Ready to report a problem?" id="Siap melaporkan masalah?" />
        <x-t tag="p" class="mx-auto mb-8 max-w-[520px] text-[16.5px] leading-relaxed text-white/80"
             en="Join the residents of Desa Punggul who already use Bantu Desa."
             id="Bergabunglah bersama warga Desa Punggul yang telah menggunakan Bantu Desa." />
        <a href="{{ route('chat.index') }}" class="{{ $btn }} border-transparent bg-white px-[26px] py-3.5 text-[15px] text-[#1A4731] hover:bg-[#E8F0EA] hover:shadow-[0_8px_24px_rgba(0,0,0,0.18)] focus-visible:outline-white"><x-t en="Get Started" id="Mulai Sekarang" /></a>
    </div>
</section>

</main>

{{-- ── 7. Footer ── --}}
<footer class="bg-[#0F2A1D] pt-14 pb-7 text-white">
    <div class="mx-auto max-w-[1160px] px-4 sm:px-6">
        <div class="flex flex-col items-start justify-between gap-8 border-b border-white/10 pb-8 sm:flex-row sm:flex-wrap">
            <div>
                <a href="{{ route('home') }}" aria-label="Bantu Desa" class="flex items-center gap-2.5">
                    @include('partials.bantu-mark', ['size' => 36, 'color' => '#FFFFFF', 'cut' => '#0F2A1D'])
                    <span class="text-[19px] leading-none font-extrabold tracking-[-0.02em]">Bantu<span class="font-medium"> Desa</span></span>
                </a>
                <x-t tag="p" class="mt-3.5 max-w-[300px] text-sm leading-relaxed text-white/60"
                     en="Helping residents, one report at a time."
                     id="Membantu warga, satu laporan pada satu waktu." />
            </div>
            <ul class="flex flex-wrap gap-x-7 gap-y-2">
                @guest
                    <li><a href="{{ route('login') }}" class="text-sm font-medium text-white/80 transition-colors hover:text-white"><x-t en="Login" id="Masuk" /></a></li>
                @endguest
                <li><a href="{{ route('chat.index') }}" class="text-sm font-medium text-white/80 transition-colors hover:text-white"><x-t en="Chat with Sari" id="Chat dengan Sari" /></a></li>
                <li><a href="mailto:ppidpungguljaya@gmail.com" class="text-sm font-medium text-white/80 transition-colors hover:text-white"><x-t en="Contact Us" id="Hubungi Kami" /></a></li>
            </ul>
        </div>
        <div class="flex flex-col justify-between gap-3 pt-6 text-[13px] text-white/50 sm:flex-row sm:flex-wrap">
            <span>© {{ date('Y') }} Bantu Desa · Desa Punggul</span>
            <span>
                <a href="tel:+6236117993304" class="underline-offset-2 hover:text-white hover:underline">036117993304</a>
                · <a href="mailto:ppidpungguljaya@gmail.com" class="underline-offset-2 hover:text-white hover:underline">ppidpungguljaya@gmail.com</a>
                {{-- Discreet staff entry — intentionally low-key --}}
                <a href="{{ route('admin.login') }}" class="ml-3 text-xs no-underline opacity-40 hover:opacity-70">Admin</a>
            </span>
        </div>
    </div>
</footer>

<script>
    // "Cara Kerja" stepper: dot travels 1 → 2 → 3; a step turns into ✓ as the
    // dot leaves it (step 3 on arrival). Loops while the section is visible;
    // skipped entirely under reduced motion (static numbers + dashed line).
    (function () {
        var list = document.getElementById('bd-steps');
        var track = document.getElementById('bd-steps-track');
        if (!list || !track) return;
        var steps = list.querySelectorAll('[data-step]');

        // Mobile (vertical) steps have different heights: size the line to end
        // at the last circle and compute where circle 2 sits along it.
        // Desktop columns are equal, so the stops are simply 0 / .5 / 1.
        var mobile = window.matchMedia('(max-width: 767px)');
        var stops = [0, 0.5, 1];
        function layout() {
            if (!mobile.matches) { list.style.removeProperty('--len'); stops = [0, 0.5, 1]; return; }
            var top = list.getBoundingClientRect().top;
            var c = Array.prototype.map.call(steps, function (li) {
                var r = li.firstElementChild.getBoundingClientRect();
                return r.top - top + r.height / 2;
            });
            var len = c[2] - c[0];
            list.style.setProperty('--len', len + 'px');
            stops = [0, (c[1] - c[0]) / len, 1];
        }
        layout();
        window.addEventListener('resize', layout);
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        var dot = track.querySelector('[data-dot]');
        var fill = track.querySelector('[data-fill]');
        var TRAVEL = 1200, timers = [], running = false;

        function at(ms, fn) { timers.push(setTimeout(fn, ms)); }
        function done(i, on) { steps[i].toggleAttribute('data-done', on); }
        function move(p) { track.style.setProperty('--p', p); }

        function cycle() {
            timers.forEach(clearTimeout); timers = [];
            steps.forEach(function (_, i) { done(i, false); });
            // Jump back to step 1 without animating the dot/fill backwards
            [dot, fill].forEach(function (el) { el.style.transition = 'none'; });
            move(0);
            track.getBoundingClientRect();
            [dot, fill].forEach(function (el) { el.style.transition = ''; });
            at(150, function () { dot.style.opacity = '1'; });
            var t = 900;
            at(t, function () { done(0, true); move(stops[1]); }); // leave 1
            t += TRAVEL + 500;
            at(t, function () { done(1, true); move(1); });     // leave 2
            t += TRAVEL;
            at(t, function () { done(2, true); dot.style.opacity = '0'; }); // arrive 3
            t += 2400;
            at(t, cycle);                                        // reset + loop
        }
        function stop() {
            running = false;
            timers.forEach(clearTimeout); timers = [];
        }
        new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting && !running) { running = true; cycle(); }
            else if (!entries[0].isIntersecting && running) stop();
        }, { threshold: 0.4 }).observe(list);
    })();

    // Language toggling is handled by js/lang.js + lang-sync.js (see <head>).
    // Mobile menu toggle — .open on the nav reveals #bd-menu (group-[.open]).
    (function () {
        var nav = document.getElementById('bd-nav');
        var btn = document.getElementById('bd-burger');
        function setOpen(open) {
            nav.classList.toggle('open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        btn.addEventListener('click', function () { setOpen(!nav.classList.contains('open')); });
        document.querySelectorAll('#bd-menu a').forEach(function (a) {
            a.addEventListener('click', function () { setOpen(false); });
        });
        // Close if the viewport grows to desktop while open
        window.matchMedia('(min-width: 768px)').addEventListener('change', function (e) { if (e.matches) setOpen(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
    })();
</script>
</body>
</html>
