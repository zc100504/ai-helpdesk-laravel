<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    {{-- Tailwind page (like chat/login): layouts/head is NOT included — its
         design-system.css reset would override Tailwind's spacing utilities.
         The language bits it provides are repeated below. --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kirim Laporan | Bantu Desa</title>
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
    $user   = auth()->user();

    // Back link returns to where the form was opened: its own chat, or
    // My Reports for a manual report ([url, en, id] like layouts/villager)
    $back = match (true) {
        (bool) $conversationId      => [route('chat.open', $conversationId), 'Back to chat', 'Kembali ke chat'],
        $user?->role === 'villager' => [route('my.reports'), 'Back to My Reports', 'Kembali ke Laporan Saya'],
        default                     => [route('chat.index'), 'Back to chat', 'Kembali ke chat'],
    };

    // EN/ID sliding pill — same component as home/login/chat
    $pill     = 'group/lang relative grid grid-cols-2 rounded-full border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 p-0.5';
    $pillKnob = 'pointer-events-none absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-full bg-[#1A4731] transition-all duration-200 group-has-[.lang-id.active]/lang:translate-x-full';
    $pillBtn  = "relative z-10 rounded-full px-2.5 py-0.5 text-xs font-medium text-[#4A5E50] dark:text-[#9AAEA1] transition-all duration-200 before:absolute before:inset-x-0 before:-inset-y-3 before:content-[''] hover:text-[#1A4731] dark:hover:text-[#8FD3AC] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B] [&.active]:text-white [&.active]:hover:text-white";
    $focus    = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';

    // 16px on mobile so iOS doesn't zoom into the field
    $field = fn ($name) => 'block w-full rounded-xl border bg-white dark:bg-[#161E1A] px-4 py-3 text-base text-[#0F1A12] dark:text-[#E6ECE8] outline-none transition placeholder:text-gray-400 dark:placeholder:text-[#6F8277] focus:ring-4 sm:text-[15px] '
        . ($errors->has($name) ? 'border-red-400 focus:border-red-400 focus:ring-red-100 dark:focus:ring-red-500/20' : 'border-gray-300 hover:border-gray-400 dark:border-white/20 dark:hover:border-white/30 focus:border-[#1A4731] dark:focus:border-[#8FD3AC] focus:ring-[#1A4731]/10 dark:focus:ring-[#8FD3AC]/15');
    $label = 'block text-sm font-semibold text-[#0F1A12] dark:text-[#E6ECE8]';
    $hint  = 'mt-1 text-[12.5px] leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]';
    $err   = 'mt-1.5 text-[12.5px] text-red-600 dark:text-red-400';
    $ph    = fn ($en, $id) => 'data-ph-en="' . e($en) . '" data-ph-id="' . e($id) . '" placeholder="' . e($locale === 'en' ? $en : $id) . '"';

    $fromChat = filled($aiSummary) || filled($descriptionPrefill);
@endphp

<body class="min-h-dvh bg-[#F7F5F0] dark:bg-[#0F1512] text-[#0F1A12] dark:text-[#E6ECE8] antialiased">

    {{-- Top bar --}}
    <header class="sticky top-0 z-10 border-b border-gray-200/70 dark:border-white/10 bg-[#F7F5F0]/90 dark:bg-[#0F1512]/90 backdrop-blur">
        {{-- Full-width header like layouts/villager; the form below stays narrow --}}
        <div class="flex h-14 items-center justify-between gap-3 px-4 sm:px-6">
            {{-- Same back link as auth/login + auth/register --}}
            <a href="{{ $back[0] }}" class="-ml-1 inline-flex items-center gap-1 rounded-lg px-1 py-3 text-xs text-gray-400 dark:text-[#6F8277] transition-colors hover:text-gray-700 dark:hover:text-[#E6ECE8] {{ $focus }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                <x-t :en="$back[1]" :id="$back[2]" />
            </a>
            <div role="group" aria-label="Language selector" class="{{ $pill }}">
                <span class="{{ $pillKnob }}" aria-hidden="true"></span>
                <button type="button" data-lang-toggle="en" aria-label="Switch to English" class="{{ $pillBtn }} {{ $locale === 'en' ? 'active' : '' }}">EN</button>
                <button type="button" data-lang-toggle="id" aria-label="Switch to Indonesian" class="{{ $pillBtn }} lang-id {{ $locale === 'id' ? 'active' : '' }}">ID</button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-2xl px-4 pt-8 pb-12 sm:pt-10">

        {{-- Heading --}}
        <div class="mb-6 sm:mb-8">
            <x-t tag="p" class="text-xs font-semibold tracking-wide text-[#2A6B4B] dark:text-[#8FD3AC] uppercase" en="Desa Punggul · Village office" id="Desa Punggul · Kantor desa" />
            <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.02em] sm:text-[28px]"><x-t en="Submit a report" id="Kirim laporan" /></h1>
            <x-t tag="p" class="mt-2 max-w-lg text-sm leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]"
                 en="Your report goes to the village office and is handled by the officer in charge. You'll get a report number to track it."
                 id="Laporan Anda dikirim ke kantor desa dan ditangani petugas yang berwenang. Anda akan menerima nomor laporan untuk memantaunya." />
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 flex gap-2.5 rounded-xl border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 px-4 py-3 text-sm text-red-800 dark:text-red-300">
                <svg class="mt-0.5 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form id="ticketForm" method="POST" action="{{ route('ticket.store') }}" novalidate class="space-y-5">
            @csrf
            {{-- The chat this form was opened from (none for a manual report) --}}
            @if ($conversationId)
                <input type="hidden" name="conversation_id" value="{{ $conversationId }}">
            @endif

            {{-- ── Your report ── --}}
            <section class="rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] p-5 shadow-[0_1px_2px_rgba(15,26,18,0.04)] sm:p-7">
                <div class="mb-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="flex size-7 items-center justify-center rounded-full bg-[#E8F0EA] dark:bg-[#1E3428] text-xs font-bold text-[#1A4731] dark:text-[#8FD3AC]">1</span>
                        <x-t tag="h2" class="text-base font-bold" en="Your report" id="Laporan Anda" />
                        @if ($aiSummary)
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#E8F0EA] dark:bg-[#1E3428] px-2 py-0.5 text-[11px] font-semibold text-[#1A4731] dark:text-[#8FD3AC]">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.2 6.6L21 11l-6.8 2.4L12 20l-2.2-6.6L3 11l6.8-2.4z"/></svg>
                                <x-t en="AI summary" id="Ringkasan AI" />
                            </span>
                        @endif
                    </div>
                    {{-- Subject + details both come from /summarise, so the AI note covers the whole card --}}
                    @if ($aiSummary && $aiSubject)
                        <x-t tag="p" class="mt-2 {{ $hint }}" en="Sari filled in the subject and details from your conversation. Check them, and edit or add details if needed."
                             id="Sari sudah mengisi judul dan detail dari percakapan Anda. Periksa, lalu ubah atau tambahkan detail bila perlu." />
                    @elseif ($aiSummary)
                        <x-t tag="p" class="mt-2 {{ $hint }}" en="Sari summarised your conversation in the details. Check it, and edit or add details if needed."
                             id="Sari sudah meringkas percakapan Anda di detail laporan. Periksa, lalu ubah atau tambahkan detail bila perlu." />
                    @endif
                </div>

                <div class="space-y-5">
                    <div>
                        <label for="subject" class="{{ $label }}"><x-t en="Subject" id="Judul laporan" /> <span class="text-red-500">*</span></label>
                        <input type="text" id="subject" name="subject" maxlength="255" required
                               class="mt-2 {{ $field('subject') }}"
                               {!! $ph('A short summary of the problem', 'Ringkasan singkat masalah Anda') !!}
                               value="{{ old('subject', $subjectPrefill) }}">
                        @error('subject') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="description" class="{{ $label }}"><x-t en="Details" id="Detail laporan" /> <span class="text-red-500">*</span></label>
                        {{-- With an AI summary the note sits in the card header instead --}}
                        @if ($aiSummary)
                        @elseif ($fromChat)
                            <x-t tag="p" class="{{ $hint }}" en="Filled in from your chat with Sari. Edit it if needed."
                                 id="Diisi dari percakapan Anda dengan Sari. Ubah bila perlu." />
                        @else
                            <x-t tag="p" class="{{ $hint }}" en="What happened, where, and since when?"
                                 id="Apa yang terjadi, di mana, dan sejak kapan?" />
                        @endif
                        <textarea id="description" name="description" rows="7" required
                                  class="mt-2 min-h-36 resize-y leading-relaxed {{ $field('description') }}"
                                  {!! $ph('Describe the problem in more detail', 'Jelaskan masalah Anda lebih lengkap') !!}>{{ old('description', $aiSummary ?? $descriptionPrefill) }}</textarea>
                        @error('description') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- ── Contact ── --}}
            <section class="rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] p-5 shadow-[0_1px_2px_rgba(15,26,18,0.04)] sm:p-7">
                <div class="mb-5 flex items-center gap-2.5">
                    <span class="flex size-7 items-center justify-center rounded-full bg-[#E8F0EA] dark:bg-[#1E3428] text-xs font-bold text-[#1A4731] dark:text-[#8FD3AC]">2</span>
                    <x-t tag="h2" class="text-base font-bold" en="How can we reach you?" id="Bagaimana kami menghubungi Anda?" />
                </div>

                <div class="space-y-5">
                    <div>
                        <label for="user_name" class="{{ $label }}"><x-t en="Full name" id="Nama lengkap" /> <span class="text-red-500">*</span></label>
                        <input type="text" id="user_name" name="user_name" maxlength="255" autocomplete="name" required
                               class="mt-2 {{ $field('user_name') }}"
                               {!! $ph('Your full name', 'Nama lengkap Anda') !!}
                               value="{{ old('user_name', $user?->name) }}">
                        @error('user_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="user_phone" class="{{ $label }}"><x-t en="Phone number" id="Nomor HP" /></label>
                            <input type="tel" id="user_phone" name="user_phone" maxlength="30" autocomplete="tel" inputmode="tel"
                                   class="mt-2 {{ $field('user_phone') }}"
                                   placeholder="081234567890"
                                   value="{{ old('user_phone', $user?->phone) }}">
                            @error('user_phone') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="user_email" class="{{ $label }}"><x-t en="Email" id="Email" /> <x-t class="font-normal text-gray-400 dark:text-[#6F8277]" en="(optional)" id="(opsional)" /></label>
                            <input type="email" id="user_email" name="user_email" maxlength="255" autocomplete="email"
                                   class="mt-2 {{ $field('user_email') }}"
                                   placeholder="nama@contoh.com"
                                   value="{{ old('user_email', $user?->email) }}">
                            @error('user_email') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- The report belongs to the account (user_id); these are contact details only --}}
                    <div class="flex gap-2.5 rounded-xl bg-[#F7F5F0] dark:bg-[#0F1512] px-4 py-3 text-[12.5px] leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]">
                        <svg class="mt-0.5 shrink-0 text-[#2A6B4B] dark:text-[#8FD3AC]" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        <x-t en="Village staff will contact you here about this report. It's saved to your account, so you can follow it in My Reports."
                             id="Petugas desa akan menghubungi Anda di sini soal laporan ini. Laporan tersimpan di akun Anda, jadi bisa dipantau di Laporan Saya." />
                    </div>
                </div>
            </section>

            <button type="submit" id="submitBtn"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-full bg-[#1A4731] text-[15px] font-semibold text-white transition-colors hover:bg-[#2A6B4B] disabled:cursor-wait disabled:opacity-70 {{ $focus }}">
                <svg data-spinner class="hidden size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <x-t data-label en="Send report" id="Kirim laporan" />
                <x-t data-sending class="hidden" en="Sending…" id="Mengirim…" />
            </button>
            <x-t tag="p" class="text-center text-xs text-gray-400 dark:text-[#6F8277]" en="Fields marked * are required." id="Kolom bertanda * wajib diisi." />
        </form>
    </main>

<script>
// Placeholders follow the EN/ID toggle (lang.js only swaps text)
document.querySelectorAll('[data-lang-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var key = btn.dataset.langToggle === 'en' ? 'phEn' : 'phId';
        document.querySelectorAll('[data-ph-en]').forEach(function (el) { el.placeholder = el.dataset[key]; });
    });
});

// Submitting runs ML triage server-side (a few seconds) — show progress and
// block double submits
document.getElementById('ticketForm').addEventListener('submit', function () {
    var btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.querySelector('[data-spinner]').classList.remove('hidden');
    btn.querySelector('[data-label]').classList.add('hidden');
    btn.querySelector('[data-sending]').classList.remove('hidden');
});
</script>
</body>
</html>
