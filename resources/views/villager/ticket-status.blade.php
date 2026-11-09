@extends('layouts.villager')

@section('title', '#' . str_pad($ticket->id, 3, '0', STR_PAD_LEFT) . ' ' . $ticket->subject)

@php
    $back  = [route('my.reports'), 'My Reports', 'Laporan Saya'];
    $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
    $card  = 'rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] p-5 shadow-[0_1px_2px_rgba(15,26,18,0.04)] sm:p-6';
    $wita  = fn ($date) => $date?->copy()->setTimezone('Asia/Makassar');

    // Progress: Submitted → Under review → In progress → Resolved
    $isReviewed = in_array($ticket->status, ['in_progress', 'resolved', 'Ditangguhkan'], true);
    $isResolved = $ticket->status === 'resolved';
    $steps = [
        ['Submitted',    'Diajukan',     'done'],
        ['Under review', 'Diverifikasi', $isReviewed ? 'done' : ($ticket->status === 'open' ? 'current' : 'todo')],
        ['In progress',  'Diproses',     $isResolved ? 'done' : ($isReviewed ? 'current' : 'todo')],
        ['Resolved',     'Selesai',      $isResolved ? 'done' : 'todo'],
    ];
    // Stepper animation plays only the latest change: from the last
    // finished step to the step the staff just moved it to ($target =
    // the current step, or the last ✓ once resolved)
    $states = array_column($steps, 2);
    $target = array_search('current', $states, true);
    if ($target === false) {
        $target = (int) array_key_last(array_filter($states, fn ($s) => $s === 'done'));
    }
    $from = max(0, $target - 1);

    $flash = 'mb-5 flex gap-2.5 rounded-xl border px-4 py-3 text-sm';
@endphp

@section('content')
    @if (session('success'))
        <div role="status" class="{{ $flash }} border-[#1A4731]/15 dark:border-[#8FD3AC]/20 bg-[#E8F0EA] dark:bg-[#1E3428] text-[#1A4731] dark:text-[#8FD3AC]">@include('partials.flash-text', ['msg' => session('success')])</div>
    @endif
    @if (session('error') || $errors->any())
        <div role="alert" class="{{ $flash }} border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-red-800 dark:text-red-300">@include('partials.flash-text', ['msg' => session('error') ?? $errors->first()])</div>
    @endif

    {{-- ── Summary + progress ── --}}
    <section class="{{ $card }}">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-gray-400 dark:text-[#6F8277]">
                <span class="font-mono font-medium">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
                · {{ $wita($ticket->created_at)->format('d M Y, H:i') }} WITA
            </p>
            @include('partials.report-status', ['status' => $ticket->status])
        </div>
        <h1 class="mt-2 text-xl font-bold tracking-[-0.02em] sm:text-2xl">{{ $ticket->subject }}</h1>
        @if ($isResolved && $ticket->resolved_at)
            <x-t tag="p" class="mt-1 text-sm text-[#2A6B4B] dark:text-[#8FD3AC]"
                 :en="'Resolved on ' . $wita($ticket->resolved_at)->format('d M Y')"
                 :id="'Diselesaikan pada ' . $wita($ticket->resolved_at)->format('d M Y')" />
        @endif

        {{-- Stepper: dashed connector, solid
             fill + travelling dot driven by --p (0 → 1, step i sits at i/3).
             Server renders the FINAL state (no-JS / reduced motion). The
             script rewinds to the last finished step ($from) and plays only
             the latest change: dot travels $from → $target, which then lights
             up (current = amber pulse, or ✓ once resolved). Plays once. --}}
        <ol id="bd-ticket-steps" data-from="{{ $from }}" data-target="{{ $target }}" aria-label="Progres laporan"
            class="relative mt-7 grid grid-cols-4 before:absolute before:top-4 before:right-[12.5%] before:left-[12.5%] before:border-t-2 before:border-dashed before:border-[#1A4731]/25 before:content-[''] dark:before:border-[#8FD3AC]/25">
            <div data-track aria-hidden="true" style="--p: {{ $target / 3 }}" class="pointer-events-none absolute top-4 right-[12.5%] left-[12.5%] h-0">
                <div data-fill class="absolute top-0 left-0 h-0.5 w-[calc(var(--p)*100%)] -translate-y-1/2 rounded-full bg-[#1A4731] transition-[width] duration-[1200ms] ease-in-out dark:bg-[#8FD3AC]"></div>
                <div data-dot class="absolute top-0 left-[calc(var(--p)*100%)] size-3.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-[#1A4731] opacity-0 shadow-[0_0_0_5px_rgba(26,71,49,0.18)] transition-[left,opacity] duration-[1200ms] ease-in-out dark:bg-[#8FD3AC] dark:shadow-[0_0_0_5px_rgba(143,211,172,0.2)]"></div>
            </div>
            @foreach ($steps as $i => [$en, $id, $state])
                <li data-step data-state="{{ $state }}" class="group relative flex flex-col items-center text-center" @if ($state === 'current') aria-current="step" @endif>
                    <span class="relative z-10 flex size-8 items-center justify-center rounded-full border-2 text-xs font-bold shadow-[0_0_0_4px_#fff] transition-all duration-300 dark:shadow-[0_0_0_4px_#161E1A]
                                 border-gray-200 bg-white text-gray-400 dark:border-white/15 dark:bg-[#161E1A] dark:text-[#6F8277]
                                 group-data-[state=done]:scale-105 group-data-[state=done]:border-[#1A4731] group-data-[state=done]:bg-[#1A4731] group-data-[state=done]:text-white dark:group-data-[state=done]:border-[#8FD3AC] dark:group-data-[state=done]:bg-[#8FD3AC] dark:group-data-[state=done]:text-[#0F1512]
                                 group-data-[state=current]:scale-110 group-data-[state=current]:border-amber-500 group-data-[state=current]:bg-amber-500 group-data-[state=current]:text-white">
                        {{-- "In progress" pulse on the current step --}}
                        <span class="absolute inset-0 hidden rounded-full bg-amber-500/50 group-data-[state=current]:block motion-safe:animate-ping" aria-hidden="true"></span>
                        <span class="relative transition-all duration-300 group-data-[state=done]:scale-50 group-data-[state=done]:opacity-0">{{ $i + 1 }}</span>
                        <svg class="absolute scale-50 opacity-0 transition-all duration-300 group-data-[state=done]:scale-100 group-data-[state=done]:opacity-100" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <x-t class="mt-2 px-1 text-[11px] leading-tight text-gray-400 transition-colors duration-300 sm:text-xs dark:text-[#6F8277] group-data-[state=current]:font-semibold group-data-[state=current]:text-amber-700 dark:group-data-[state=current]:text-amber-300 group-data-[state=done]:font-semibold group-data-[state=done]:text-[#0F1A12] dark:group-data-[state=done]:text-[#E6ECE8]" :en="$en" :id="$id" />
                </li>
            @endforeach
        </ol>

        @if ($ticket->status === 'Ditangguhkan')
            <x-t tag="p" class="mt-6 rounded-xl bg-rose-50 dark:bg-rose-500/10 px-4 py-3 text-[13px] text-rose-800 dark:text-rose-300"
                 en="This report is on hold for now. The village officer will continue it as soon as possible."
                 id="Laporan ini sedang ditangguhkan. Petugas desa akan melanjutkannya secepatnya." />
        @endif
    </section>

    {{-- ── Resolution ── --}}
    @if ($isResolved)
        <section class="mt-4 rounded-2xl border border-[#1A4731]/15 dark:border-[#8FD3AC]/20 bg-[#E8F0EA] dark:bg-[#1E3428] p-5 sm:p-6">
            <div class="flex items-center gap-2 text-[#1A4731] dark:text-[#8FD3AC]">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
                <x-t tag="h2" class="text-base font-bold" en="How it was resolved" id="Tindakan penyelesaian" />
            </div>
            @if ($ticket->resolvedBy)
                <p class="mt-1 text-[13px] text-[#4A5E50] dark:text-[#9AAEA1]">
                    <x-t en="By" id="Oleh" /> <span class="font-semibold text-[#0F1A12] dark:text-[#E6ECE8]">{{ $ticket->resolvedBy->name }}</span>@if ($ticket->resolvedBy->department) · {{ $ticket->resolvedBy->department }}@endif
                </p>
            @endif
            <p class="mt-3 rounded-xl bg-white dark:bg-[#161E1A] px-4 py-3 text-sm leading-relaxed whitespace-pre-line">{{ $ticket->resolution_notes }}</p>
        </section>
    @endif

    {{-- ── Rating ── --}}
    @if ($ticket->rated_at)
        <section class="mt-4 {{ $card }}">
            <x-t tag="h2" class="text-base font-bold" en="Your rating" id="Penilaian Anda" />
            <p class="mt-2 flex items-center gap-2">
                <span class="text-2xl tracking-wider text-amber-400" aria-label="{{ $ticket->rating }} out of 5 stars">{{ str_repeat('★', $ticket->rating) }}<span class="text-gray-200 dark:text-white/15">{{ str_repeat('★', 5 - $ticket->rating) }}</span></span>
                <span class="text-sm font-semibold">{{ $ticket->rating }}/5</span>
            </p>
            @if ($ticket->rating_comment)
                <p class="mt-2 text-sm text-[#4A5E50] italic dark:text-[#9AAEA1]">"{{ $ticket->rating_comment }}"</p>
            @endif
        </section>
    @elseif ($ticket->canBeRated())
        <section class="mt-4 {{ $card }}">
            <x-t tag="h2" class="text-base font-bold" en="How satisfied are you with the resolution?" id="Seberapa puas Anda dengan penyelesaian ini?" />
            <x-t tag="p" class="mt-1 text-[13px] text-[#4A5E50] dark:text-[#9AAEA1]" en="Your feedback helps the village team improve." id="Masukan Anda membantu tim desa menjadi lebih baik." />
            <form method="POST" action="{{ route('tickets.rate', $ticket) }}" id="rating-form" class="mt-4">
                @csrf
                <div class="star-rating flex gap-1.5" role="radiogroup" aria-label="Rating">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" class="star-btn rounded text-[34px] leading-none text-gray-300 transition hover:scale-110 dark:text-white/15 [&.active]:text-amber-400 [&.hover]:text-amber-400 {{ $focus }}"
                                data-value="{{ $i }}" role="radio" aria-checked="false"
                                aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }}">★</button>
                    @endfor
                </div>
                <div class="mt-1 min-h-5 text-[13px] text-[#4A5E50] dark:text-[#9AAEA1]" id="star-caption" aria-live="polite"></div>
                <input type="hidden" name="rating" id="rating-value" value="{{ old('rating') }}">
                <textarea name="rating_comment" id="rating-comment" maxlength="500" rows="3"
                          class="mt-3 block w-full resize-y rounded-xl border border-gray-300 bg-white px-4 py-3 text-base outline-none transition placeholder:text-gray-400 hover:border-gray-400 focus:border-[#1A4731] focus:ring-4 focus:ring-[#1A4731]/10 sm:text-sm dark:border-white/20 dark:bg-[#0F1512] dark:placeholder:text-[#6F8277] dark:hover:border-white/30 dark:focus:border-[#8FD3AC] dark:focus:ring-[#8FD3AC]/15"
                          placeholder="{{ app()->getLocale() === 'en' ? 'Optional: tell us more about your experience...' : 'Opsional: ceritakan pengalaman Anda...' }}">{{ old('rating_comment') }}</textarea>
                <div class="mt-4 flex justify-end">
                    <button type="submit" id="rating-submit" disabled
                            class="h-10 rounded-full bg-[#1A4731] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#2A6B4B] disabled:cursor-not-allowed disabled:opacity-40 {{ $focus }}">
                        <x-t en="Submit rating" id="Kirim penilaian" />
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- ── Details ── --}}
    <section class="mt-4 {{ $card }}">
        <x-t tag="h2" class="text-base font-bold" en="Report details" id="Detail laporan" />
        <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            <div>
                <x-t tag="dt" class="text-xs font-semibold tracking-wide text-gray-400 uppercase dark:text-[#6F8277]" en="Reference" id="Nomor laporan" />
                <dd class="mt-1 font-mono">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</dd>
            </div>
            <div>
                <x-t tag="dt" class="text-xs font-semibold tracking-wide text-gray-400 uppercase dark:text-[#6F8277]" en="Submitted" id="Diajukan" />
                <dd class="mt-1">{{ $wita($ticket->created_at)->format('d M Y, H:i') }} WITA</dd>
            </div>
            <div class="sm:col-span-2">
                <x-t tag="dt" class="text-xs font-semibold tracking-wide text-gray-400 uppercase dark:text-[#6F8277]" en="Description" id="Deskripsi" />
                <dd class="mt-1 leading-relaxed whitespace-pre-line text-[#0F1A12]/90 dark:text-[#E6ECE8]/90">{{ $ticket->description }}</dd>
            </div>
        </dl>
    </section>
@endsection

@push('scripts')
<script>
// Progress stepper: rewind to the last finished step, then play the latest
// change once when it scrolls into view (see #bd-ticket-steps comment).
(function () {
    var list = document.getElementById('bd-ticket-steps');
    var from = Number(list.dataset.from), target = Number(list.dataset.target);
    if (from === target || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var steps = list.querySelectorAll('[data-step]');
    var track = list.querySelector('[data-track]');
    var fill  = track.querySelector('[data-fill]');
    var dot   = track.querySelector('[data-dot]');
    var finalState = steps[target].dataset.state;

    // Rewind without animating backwards
    for (var i = from + 1; i < steps.length; i++) steps[i].dataset.state = 'todo';
    [fill, dot].forEach(function (el) { el.style.transition = 'none'; });
    track.style.setProperty('--p', from / 3);
    track.getBoundingClientRect();
    [fill, dot].forEach(function (el) { el.style.transition = ''; });

    function play() {
        setTimeout(function () { dot.style.opacity = '1'; }, 300);
        setTimeout(function () { track.style.setProperty('--p', target / 3); }, 700);
        setTimeout(function () {
            steps[target].dataset.state = finalState;
            dot.style.opacity = '0';
        }, 700 + 1200);
    }
    var io = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) { io.disconnect(); play(); }
    }, { threshold: 0.5 });
    io.observe(list);
})();
</script>
@endpush

@if ($ticket->canBeRated() && ! $ticket->rated_at)
@push('scripts')
<script>
(function () {
    const stars   = document.querySelectorAll('#rating-form .star-btn');
    const input   = document.getElementById('rating-value');
    const caption = document.getElementById('star-caption');
    const submit  = document.getElementById('rating-submit');
    const form    = document.getElementById('rating-form');
    const comment = document.getElementById('rating-comment');
    const text = {
        en: { words: ['', 'Very dissatisfied', 'Dissatisfied', 'Okay', 'Satisfied', 'Very satisfied'],
              placeholder: 'Optional: tell us more about your experience...' },
        id: { words: ['', 'Sangat tidak puas', 'Tidak puas', 'Cukup', 'Puas', 'Sangat puas'],
              placeholder: 'Opsional: ceritakan pengalaman Anda...' },
    };
    // Server locale at first; lang.js may switch it (stored choice / toggle)
    let lang = document.documentElement.lang === 'en' ? 'en' : 'id';

    function relabel() {
        caption.textContent = text[lang].words[Number(input.value)] || '';
        comment.placeholder = text[lang].placeholder;
    }

    function paint(value, cls) {
        stars.forEach((s, i) => s.classList.toggle(cls, i < value));
    }

    function setRating(value) {
        input.value = value;
        paint(value, 'active');
        stars.forEach((s, i) => s.setAttribute('aria-checked', String(i + 1 === value)));
        relabel();
        submit.disabled = false;
    }

    // Follow lang.js: initial stored language, then toggle clicks
    document.addEventListener('DOMContentLoaded', () => {
        lang = document.documentElement.lang === 'en' ? 'en' : 'id';
        relabel();
    });
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-lang-toggle]');
        if (btn) { lang = btn.getAttribute('data-lang-toggle'); relabel(); }
    });

    stars.forEach(star => {
        const value = Number(star.dataset.value);
        star.addEventListener('click', () => setRating(value));
        star.addEventListener('mouseenter', () => paint(value, 'hover'));
        star.addEventListener('mouseleave', () => paint(0, 'hover'));
    });

    // Restore the choice after a validation error
    if (input.value) setRating(Number(input.value));

    form.addEventListener('submit', () => { submit.disabled = true; });
})();
</script>
@endpush
@endif
