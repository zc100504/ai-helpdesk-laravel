<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    {{-- Tailwind page (same layout as auth/login.blade.php): layouts/head is NOT included —
         its design-system.css reset would override Tailwind's spacing
         utilities. The language bits it provides are repeated below. --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Bantu Desa</title>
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

        {{-- ── Left: photo panel (decorative, desktop only — hidden below 800px) ──
             Drop a real photo at public/img/register-hero.webp (~1200px wide,
             <250KB, your own or village-supplied) and it replaces the drawn
             placeholder scene automatically. Set $heroCaption to credit it. --}}
        @php
            $heroFile    = 'img/register-hero.webp';
            $hasHero     = file_exists(public_path($heroFile));
            $heroCaption = null; // e.g. 'Foto: Kantor Desa Punggul'
        @endphp
        <aside aria-hidden="true"
               class="relative hidden h-full min-h-[584px] w-full flex-col overflow-hidden rounded-2xl bg-[#1A4731] px-[38px] py-9 text-white min-[800px]:flex">

            @if ($hasHero)
                <img src="{{ asset($heroFile) }}" alt="" class="absolute inset-0 h-full w-full object-cover object-center">
            @else
                {{-- Placeholder scene (drawn, no external asset): sky, hills,
                     candi bentar gate, rice terraces, palms --}}
                <svg class="absolute inset-0 h-full w-full" viewBox="0 0 400 600" preserveAspectRatio="xMidYMid slice" fill="none">
                    <defs>
                        <linearGradient id="bd-sky" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#7FAE90"/>
                            <stop offset="0.6" stop-color="#D9E8D6"/>
                        </linearGradient>
                    </defs>
                    <rect width="400" height="600" fill="url(#bd-sky)"/>
                    <circle cx="292" cy="168" r="44" fill="#F6E3A8" opacity="0.9"/>
                    <path d="M0 250 Q80 205 160 238 T320 222 T400 232 V600 H0Z" fill="#A7C7AE"/>
                    <path d="M0 300 Q100 262 200 296 T400 282 V600 H0Z" fill="#76A585"/>
                    {{-- candi bentar (split gate) --}}
                    <path d="M150 336V252h8v-24h8v-24h8v-24h8v-16h8v160z" fill="#1F4D36"/>
                    <path d="M250 336V252h-8v-24h-8v-24h-8v-24h-8v-16h-8v160z" fill="#1F4D36"/>
                    {{-- terraces --}}
                    <g stroke="#FFFFFF" stroke-opacity="0.16" stroke-width="1.5">
                        <path d="M0 340 Q200 316 400 346 V600 H0Z" fill="#4E8A63"/>
                        <path d="M0 386 Q200 356 400 392 V600 H0Z" fill="#407C56"/>
                        <path d="M0 436 Q200 402 400 442 V600 H0Z" fill="#346D4A"/>
                        <path d="M0 490 Q200 452 400 496 V600 H0Z" fill="#295E3F"/>
                        <path d="M0 548 Q200 506 400 554 V600 H0Z" fill="#1F4F34"/>
                    </g>
                    {{-- palms --}}
                    <g stroke="#163A28" stroke-linecap="round" fill="none">
                        <path d="M58 430 Q52 350 70 286" stroke-width="5"/>
                        <path d="M70 286 q-28 -4 -46 16 M70 286 q30 -8 46 12 M70 286 q-14 -26 -36 -30 M70 286 q20 -26 42 -22 M70 286 q2 -30 -4 -40" stroke-width="4"/>
                        <path d="M352 400 Q348 350 360 312" stroke-width="4"/>
                        <path d="M360 312 q-22 -2 -36 12 M360 312 q24 -6 36 10 M360 312 q-10 -20 -28 -24 M360 312 q16 -20 34 -16" stroke-width="3"/>
                    </g>
                </svg>
            @endif

            {{-- Scrims keep white text readable on any photo --}}
            <div class="pointer-events-none absolute inset-x-0 top-0 h-32 bg-linear-to-b from-[#0F2A1D]/55 to-transparent"></div>
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-[60%] bg-linear-to-t from-[#0F2A1D]/90 via-[#0F2A1D]/45 to-transparent"></div>

            <div class="relative flex items-center gap-2">
                @include('partials.bantu-mark', ['size' => 28, 'color' => '#FFFFFF', 'cut' => '#1A4731'])
                <span class="text-sm font-semibold">Bantu Desa</span>
            </div>

            <div class="relative mt-auto">
                <p class="text-[clamp(26px,2.8vw,34px)] leading-tight font-bold tracking-[-0.02em]"><x-t en="Sign up once, track every report." id="Daftar sekali, pantau semua laporan." /></p>
                <p class="mt-3 flex items-center gap-1.5 text-xs text-white/75">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                    Desa Punggul · Abiansemal, Badung
                </p>
            </div>

            @if ($hasHero && $heroCaption)
                <span class="absolute right-4 bottom-3 text-[10px] text-white/50">{{ $heroCaption }}</span>
            @endif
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
                        <x-t tag="h1" class="text-2xl font-bold tracking-[-0.02em] text-gray-900" en="Create an account" id="Buat Akun" />
                        <x-t tag="p" class="mt-1 text-[13px] text-gray-400" en="So you can track all your reports." id="Supaya Anda bisa pantau semua laporan." />
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="rounded-[7px] bg-red-50 px-3.5 py-2.5 text-sm text-red-700">{{ $errors->first() }}</div>
                    @endif

                    {{-- Field names match AuthController::register validation:
                         phone, name, email (optional), password + _confirmation --}}
                    <form method="POST" action="{{ route('register') }}" novalidate class="flex flex-col gap-4">
                        @csrf
                        <div>
                            <x-t tag="label" for="phone" class="mb-1.5 block text-[13px] font-medium text-gray-700" en="Phone Number" id="Nomor HP" />
                            <input type="tel" id="phone" name="phone" inputmode="numeric"
                                   value="{{ old('phone') }}" placeholder="08xxx"
                                   autocomplete="tel" autofocus required
                                   @error('phone') aria-invalid="true" @enderror
                                   class="{{ $input }} px-3.5 {{ $errors->has('phone') ? 'border-red-200 bg-red-50/40' : 'border-gray-200' }}">
                        </div>

                        <div>
                            <x-t tag="label" for="name" class="mb-1.5 block text-[13px] font-medium text-gray-700" en="Full Name" id="Nama Lengkap" />
                            <input type="text" id="name" name="name"
                                   value="{{ old('name') }}" placeholder="Nama Anda"
                                   autocomplete="name" required
                                   @error('name') aria-invalid="true" @enderror
                                   class="{{ $input }} px-3.5 {{ $errors->has('name') ? 'border-red-200 bg-red-50/40' : 'border-gray-200' }}">
                        </div>

                        <div>
                            <label for="email" class="mb-1.5 block text-[13px] font-medium text-gray-700">
                                Email <x-t class="text-[11px] font-normal text-gray-400" en="(optional)" id="(opsional)" />
                            </label>
                            <input type="email" id="email" name="email" autocapitalize="none" spellcheck="false"
                                   value="{{ old('email') }}" placeholder="xxx@gmail.com"
                                   autocomplete="email"
                                   @error('email') aria-invalid="true" @enderror
                                   class="{{ $input }} px-3.5 {{ $errors->has('email') ? 'border-red-200 bg-red-50/40' : 'border-gray-200' }}">
                        </div>

                        @foreach ([['password', 'Password', 'Kata sandi', 'Min. 8 characters'], ['password_confirmation', 'Confirm Password', 'Ulangi kata sandi', '••••••••']] as [$field, $en, $id, $ph])
                            <div>
                                <x-t tag="label" :for="$field" class="mb-1.5 block text-[13px] font-medium text-gray-700" :en="$en" :id="$id" />
                                <div class="relative">
                                    <input type="password" id="{{ $field }}" name="{{ $field }}" placeholder="{{ $ph }}"
                                           autocomplete="new-password" required
                                           @error('password') aria-invalid="true" @enderror
                                           class="{{ $input }} pr-11 pl-3.5 {{ $errors->has('password') ? 'border-red-200 bg-red-50/40' : 'border-gray-200' }}">
                                    <button type="button" data-pw-toggle="{{ $field }}" aria-controls="{{ $field }}" aria-pressed="false" aria-label="Tampilkan kata sandi"
                                            class="absolute top-0 right-0 flex size-10 items-center justify-center rounded-[7px] text-gray-400 transition-colors hover:text-gray-700 {{ $focus }}">
                                        <svg data-eye width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg data-eye-off class="hidden" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach

                        @include('partials.turnstile')

                        <button type="submit" class="mt-2 h-10 w-full rounded-[7px] bg-[#1A4731] text-sm font-semibold text-white transition-colors hover:bg-[#2A6B4B] active:bg-[#0F2A1D] {{ $focus }}">
                            <x-t en="Register" id="Daftar" />
                        </button>

                        {{-- Terms pages don't exist yet — inert placeholder links --}}
                        <p class="-mt-2 text-center text-[10px] leading-snug text-gray-400">
                            <x-t en="By registering, you agree to our" id="Dengan mendaftar, Anda menyetujui" />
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
                        <x-t en="Already have an account?" id="Sudah punya akun?" />
                        <a href="{{ route('login') }}" class="inline-block py-1 font-medium text-gray-600 underline underline-offset-2 transition-colors hover:text-[#1A4731] {{ $focus }}"><x-t en="Log In" id="Masuk" /></a>
                    </p>
                </div>
            </div>
        </section>
    </div>
</main>

<script>
    // Password show/hide (password + confirmation)
    document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('data-pw-toggle'));
        var eye = btn.querySelector('[data-eye]');
        var eyeOff = btn.querySelector('[data-eye-off]');
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eye.classList.toggle('hidden', show);
            eyeOff.classList.toggle('hidden', !show);
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });
</script>
</body>
</html>
