{{--
    Hero demo, under the two hero buttons: one scripted report (chat → Sari →
    suggested report → AI summary → tracking → rating) on one floating device.
    Phones always see the phone layout; larger screens start on the laptop and
    can switch, and the device reshapes live while the story keeps playing.
    Screen = partials/home-demo-screen (real HTML). Behaviour = resources/js/home-demo/
    (index: 3D or flat + controls; timeline: the story; stage3d: Three.js).
--}}
@php
    // [segment label en, id, caption en, id]
    $chapters = [
        ['Chat', 'Chat', "Tell Sari what's wrong", 'Ceritakan masalah Anda ke Sari'],
        ['Sari answers', 'Sari menjawab', 'Sari answers in everyday language', 'Sari menjawab dengan bahasa sehari-hari'],
        ['Report suggested', 'Saran laporan', 'Needs an officer? Sari suggests a report', 'Perlu petugas? Sari menyarankan laporan'],
        ['AI summary', 'Ringkasan AI', 'The form fills itself from your chat', 'Formulir terisi otomatis dari percakapan'],
        ['Track status', 'Pantau status', "Follow it until it's resolved", 'Pantau laporan sampai selesai'],
        ['Rate', 'Beri nilai', 'Tell the village how it went', 'Beri penilaian untuk petugas desa'],
    ];
    $focusRing = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
    $viewBtn = "inline-flex h-9 items-center gap-2 rounded-full px-3 text-[13px] font-semibold text-[#4A5E50] transition-colors hover:text-[#1A4731] aria-pressed:bg-[#1A4731] aria-pressed:text-white aria-pressed:hover:text-white {$focusRing}";
@endphp
<noscript><style>#demo, [data-demo-replay] { display: none; }</style></noscript>
<style>
    /* Same "thinking" mark as chat/index */
    .bd-thinking svg > * { transform-box: view-box; transform-origin: 26px 22px; animation: bd-arm 1.5s ease-in-out infinite; }
    .bd-thinking svg > :nth-child(-n+3) { animation-name: bd-core; }
    .bd-thinking svg > :nth-child(n+10):nth-child(-n+13) { animation-delay: .25s; }
    .bd-thinking svg > :nth-child(n+14) { animation-delay: .5s; }
    @keyframes bd-arm { 0%, 100% { transform: scale(1); opacity: 1; } 50% { transform: scale(.5); opacity: .35; } }
    @keyframes bd-core { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.18); } }
    @keyframes bd-sway { 0%, 100% { transform: rotate(-8deg); } 50% { transform: rotate(8deg); } }
    @media (prefers-reduced-motion: reduce) { .bd-anim, .bd-thinking svg > * { animation: none !important; } }

    /* The decorative EN/ID pill inside the screen follows the page language */
    .bd-demo-pill [data-pill] { color: #4A5E50; }
    .bd-demo-knob { transform: translateX(100%); }
    html[lang="en"] .bd-demo-knob { transform: none; }
    html:not([lang="en"]) .bd-demo-pill [data-pill="id"],
    html[lang="en"] .bd-demo-pill [data-pill="en"] { color: #fff; }
</style>

<div id="demo" class="relative">
    {{-- Screen readers get this sentence; the moving screen is hidden from them --}}
    <x-t tag="p" class="sr-only"
         en="Demo: a resident tells Sari a street light is out, Sari suggests a report and summarises it into the form, the resident tracks it until it is resolved, then rates the result."
         id="Demo: warga memberi tahu Sari lampu jalan mati, Sari menyarankan laporan dan meringkasnya ke formulir, warga memantau hingga selesai, lalu memberi penilaian." />

    {{-- Full-bleed, so the device is never cut by a visible box edge. Height
         leaves room for the nav, caption and controls on one screen; the negative
         margins are spare canvas so the device's soft shadow is never clipped. --}}
    <div id="bd-demo-stage" aria-hidden="true" inert data-mode="loading"
         class="pointer-events-none relative -my-4 aspect-[2/3] w-full overflow-hidden opacity-0 transition-opacity duration-500 min-[700px]:-my-10 min-[700px]:aspect-auto min-[700px]:h-[calc(clamp(440px,min(52vw,calc(100svh-280px)),720px)+80px)]">
        <div data-device class="@container absolute top-0 left-0 h-[640px] w-[1024px] overflow-hidden rounded-[12px] bg-[#F7F5F0] text-[#0F1A12]">
            @include('partials.home-demo-screen')
            {{-- Tap marker, moved onto whatever is being pressed --}}
            <div data-tap-dot class="absolute top-0 left-0 z-50 -mt-[22px] -ml-[22px] size-11 rounded-full border-2 border-white bg-[#0F1A12]/30 shadow-[0_2px_10px_rgba(15,26,18,0.35)]"></div>
        </div>
    </div>

    {{-- Device switch, right under the screen it controls. Phones always get the
         phone layout, so no switch there. z-20: the stage's spare canvas overlaps this row. --}}
    <div role="group" aria-label="Pilih perangkat" class="relative z-20 mx-auto mt-2 hidden w-fit gap-0.5 rounded-full border border-[#1A4731]/15 bg-white/70 p-0.5 min-[700px]:flex">
        <button type="button" data-demo-view="laptop" aria-pressed="true" aria-label="Laptop" class="{{ $viewBtn }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="11" rx="2"/><path d="M2 19h20"/></svg>
            <x-t en="Laptop" id="Laptop" />
        </button>
        <button type="button" data-demo-view="phone" aria-pressed="false" aria-label="HP" class="{{ $viewBtn }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg>
            <x-t en="Phone" id="HP" />
        </button>
    </div>

    <div class="relative mx-auto max-w-[1160px] px-4 sm:px-6">
        {{-- What is happening right now, in one line --}}
        <div class="mx-auto flex min-h-14 max-w-[720px] items-center justify-center text-center">
            @foreach ($chapters as $i => $chapter)
                <x-t data-chapter-caption="{{ $i }}" class="text-[clamp(17px,2.2vw,22px)] leading-snug font-bold tracking-[-0.01em] text-[#0F1A12]" :en="$chapter[2]" :id="$chapter[3]" />
            @endforeach
        </div>

        {{-- Video-style controls: pause (WCAG 2.2.2, this plays by itself) + one
             clickable segment per chapter --}}
        <div id="bd-demo-controls" class="mx-auto mt-2 flex max-w-[860px] items-start gap-2 sm:gap-3">
            <button type="button" data-demo-pause aria-pressed="false"
                    data-label-pause-en="Pause demo" data-label-pause-id="Jeda demo" data-label-play-en="Play demo" data-label-play-id="Putar demo"
                    aria-label="Jeda demo"
                    class="-mt-3 flex size-11 shrink-0 items-center justify-center rounded-full text-[#4A5E50] transition-colors hover:bg-[#1A4731]/8 hover:text-[#1A4731] {{ $focusRing }}">
                <svg data-icon-pause width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>
                <svg data-icon-play class="hidden" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15a1 1 0 0 0 1.5.86l12.5-7.5a1 1 0 0 0 0-1.72L8.5 3.64A1 1 0 0 0 7 4.5z"/></svg>
            </button>
            <div class="grid min-w-0 flex-1 grid-cols-6 gap-1.5">
                @foreach ($chapters as $i => $chapter)
                    <button type="button" data-chapter="{{ $i }}" aria-label="{{ app()->getLocale() === 'en' ? $chapter[0] : $chapter[1] }}"
                            class="group rounded py-2 text-left {{ $focusRing }}">
                        <span class="block h-1 overflow-hidden rounded-full bg-[#1A4731]/12 transition-colors group-hover:bg-[#1A4731]/25">
                            <span data-chapter-fill class="block h-full origin-left scale-x-0 rounded-full bg-[#1A4731]"></span>
                        </span>
                        <x-t data-chapter-label class="mt-1.5 hidden truncate text-xs font-medium text-[#4A5E50] transition-colors group-data-[current]:font-bold group-data-[current]:text-[#1A4731] md:block" :en="$chapter[0]" :id="$chapter[1]" />
                    </button>
                @endforeach
            </div>
        </div>
        <x-t tag="p" class="mt-2 text-center text-xs text-[#4A5E50]/70" en="Sample report for illustration." id="Contoh laporan untuk ilustrasi." />
    </div>
</div>
