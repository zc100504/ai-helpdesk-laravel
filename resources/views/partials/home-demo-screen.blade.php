{{--
    One copy of the demo app, included once per device by partials/home-demo.
    The same markup becomes the desktop or the mobile layout through CONTAINER
    queries (@3xl: = the device screen is at least 768px wide): viewport
    variants like md: would follow the visitor's browser, not the device.

    Decorative and scripted: no real controls (spans, not buttons/inputs) and no
    data-lang-toggle. Typed text uses data-type-en/-id, NOT data-en/-id, because
    lang.js would overwrite a half-typed string. Timeline: resources/js/home-demo/timeline.js
--}}
@php
    $mark     = ['color' => 'currentColor', 'cut' => '#F7F5F0'];
    $ripple   = '<span data-ripple class="pointer-events-none absolute inset-0 rounded-[inherit] bg-white/45 opacity-0"></span>';
    $card     = 'rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(15,26,18,0.04)] @3xl:p-6';
    $header   = 'flex h-14 shrink-0 items-center border-b border-gray-200/70 bg-[#F7F5F0]/90';
    $field    = 'mt-2 block w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-[15px] text-[#0F1A12]';
    $backLink = fn ($en, $id) => '<span class="inline-flex items-center gap-1 text-xs text-gray-400"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg><span data-en="'.e($en).'" data-id="'.e($id).'">'.e(app()->getLocale() === 'en' ? $en : $id).'</span></span>';
    $pillMock = '<span class="bd-demo-pill relative grid grid-cols-2 rounded-full border border-gray-200 bg-gray-50 p-0.5 text-xs font-medium"><span class="bd-demo-knob absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-full bg-[#1A4731]"></span><span class="relative z-10 px-2.5 py-0.5" data-pill="en">EN</span><span class="relative z-10 px-2.5 py-0.5" data-pill="id">ID</span></span>';
    $bell     = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4A5E50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>';
    $steps    = [
        ['Submitted', 'Diajukan', 'done'],
        ['Under review', 'Diverifikasi', 'current'],
        ['In progress', 'Diproses', 'todo'],
        ['Resolved', 'Selesai', 'todo'],
    ];
@endphp

<div data-fade class="absolute inset-x-0 top-7 bottom-0 @3xl:top-0">

    {{-- ── Chat (chat/index) ── --}}
    <div data-scene="chat" class="absolute inset-0 isolate flex">
        <aside class="hidden w-64 shrink-0 flex-col border-r border-gray-200/80 bg-white @3xl:flex">
            <div class="flex h-14 items-center justify-between px-4">
                <span class="text-sm font-semibold text-[#1A4731]">Bantu Desa</span>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#4A5E50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/></svg>
            </div>
            <div class="space-y-1 px-3 pb-2 text-sm">
                <div class="flex h-10 items-center gap-3 rounded-xl px-3 font-semibold text-[#1A4731]">
                    <span class="-ml-0.5 flex size-[22px] items-center justify-center rounded-full bg-[#1A4731] text-white"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span>
                    <x-t en="New Chat" id="Chat Baru" />
                </div>
                <div class="flex h-10 items-center gap-3 rounded-xl px-3 font-medium text-[#0F1A12]/80">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                    <x-t en="My Reports" id="Laporan Saya" />
                </div>
                <div class="flex h-10 items-center gap-3 rounded-xl px-3 font-medium text-[#0F1A12]/80">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>
                    <x-t en="Home" id="Beranda" />
                </div>
            </div>
            <div class="flex-1 border-t border-gray-100 px-3">
                <x-t tag="p" class="mt-4 mb-1.5 px-2 text-[11px] font-semibold tracking-wide text-gray-400 uppercase" en="Today" id="Hari Ini" />
                <x-t tag="p" data-history class="truncate rounded-lg bg-[#E8F0EA] px-2 py-2 text-[13px] font-medium text-[#1A4731]" en="Street light out" id="Lampu jalan mati" />
            </div>
            <div class="flex items-center gap-2.5 border-t border-gray-100 p-3.5">
                <span class="flex size-8 items-center justify-center rounded-full bg-[#1A4731] text-xs font-bold text-white">W</span>
                <span class="min-w-0">
                    <span class="block text-[13px] font-semibold">Wayan</span>
                    <x-t class="block text-[11px] text-gray-400" en="Villager" id="Warga" />
                </span>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <div class="{{ $header }} gap-2 px-3 @3xl:px-4">
                <svg class="mx-1 @3xl:hidden" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4A5E50" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <span class="flex size-8 items-center justify-center text-[#1A4731]">@include('partials.bantu-mark', ['size' => 28] + $mark)</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold">Sari</span>
                    <span class="flex items-center gap-1 text-[11px] text-green-700"><span class="size-1.5 rounded-full bg-green-600"></span><x-t en="Village assistant" id="Asisten desa" /></span>
                </span>
                <span class="ml-auto flex items-center gap-2">{!! $bell !!}{!! $pillMock !!}</span>
            </div>

            <div class="relative min-h-0 flex-1 overflow-hidden">
                <div class="bd-wash-top absolute inset-x-0 top-0 h-[360px]"></div>

                {{-- Empty state --}}
                <div data-welcome class="absolute inset-0 flex flex-col items-center justify-center px-4 text-center">
                    <span class="flex size-20 items-center justify-center text-[#1A4731]">@include('partials.bantu-mark', ['size' => 80] + $mark)</span>
                    <p class="mt-5 text-2xl font-bold tracking-[-0.02em]"><x-t en="Hi! I'm Sari." id="Halo! Saya Sari." /></p>
                    <x-t tag="p" class="mt-2 max-w-md text-sm leading-relaxed text-[#4A5E50]" en="Ask me about village services, or report a problem you're facing." id="Tanya saya tentang layanan desa, atau laporkan masalah Anda." />
                </div>

                {{-- Conversation --}}
                <div class="relative mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6 @3xl:px-6">
                    <div data-bubble class="flex justify-end">
                        <div class="max-w-[80%] rounded-2xl bg-[#1A4731] px-4 py-2.5 text-[15px] leading-relaxed text-white">
                            <x-t en="The street light in Banjar Punggul has been out for 3 days." id="Lampu jalan di Banjar Punggul mati sudah 3 hari." />
                        </div>
                    </div>
                    <div class="relative">
                        <div data-thinking class="bd-anim bd-thinking absolute top-0 left-0 inline-flex size-8 origin-center animate-[bd-sway_3s_ease-in-out_infinite] items-center justify-center text-[#1A4731]">
                            @include('partials.bantu-mark', ['size' => 32] + $mark)
                        </div>
                        {{-- min-h keeps the banner in the same place in both languages while typing --}}
                        <p data-type="reply" class="min-h-[104px] text-[15px] leading-relaxed @3xl:min-h-[78px]"
                           data-type-en="Sorry about that. A broken street light needs a village officer to fix it, so I can't solve this from here. Would you like to send a report to the village office?"
                           data-type-id="Maaf atas ketidaknyamanannya. Lampu jalan yang mati perlu ditangani petugas desa, jadi tidak bisa saya selesaikan dari sini. Mau kirim laporan ke kantor desa?"></p>
                    </div>
                    <div data-banner class="flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                        </div>
                        <div class="min-w-0">
                            <x-t tag="p" class="text-sm font-semibold text-amber-900" en="Follow up with a report" id="Tindak lanjut laporan" />
                            <x-t tag="p" class="mt-0.5 text-[13px] text-amber-800" en="We can help resolve this. Send an official report to the village office." id="Kami bisa bantu menyelesaikannya. Kirim laporan resmi ke kantor desa." />
                            <span data-press class="relative mt-2.5 inline-flex overflow-hidden rounded-full bg-[#1A4731] px-4 py-1.5 text-xs font-semibold text-white">
                                <x-t en="Send report" id="Kirim Laporan" />{!! $ripple !!}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Input --}}
            <div class="relative shrink-0 px-4 pt-2 pb-3 @3xl:px-6">
                <x-t tag="p" data-frozen class="absolute inset-x-4 bottom-full mb-0.5 text-center text-[12px] text-[#4A5E50]" en="Sari suggested sending a report, so this chat is closed." id="Sari menyarankan kirim laporan, jadi chat ini ditutup." />
                <div class="mx-auto flex max-w-2xl items-center gap-2 rounded-full border border-gray-200 bg-white py-1.5 pr-1.5 pl-5 shadow-[0_4px_16px_rgba(15,26,18,0.06)]">
                    <span class="relative h-[22px] min-w-0 flex-1 overflow-hidden text-[15px] leading-[22px] whitespace-nowrap">
                        <x-t data-ph class="absolute inset-0 text-gray-400" en="Ask Sari..." id="Tanya Sari..." />
                        <x-t data-ph-frozen class="absolute inset-0 truncate text-gray-400" en="Chat closed — report suggested" id="Chat ditutup — laporan disarankan" />
                        {{-- rtl outer + left-aligned: short text starts at the left, long
                             text overflows to the left, so the end stays in view like a real input --}}
                        <span class="absolute inset-0 text-left [direction:rtl]"><span data-type="input" class="inline-block [direction:ltr]"
                              data-type-en="The street light in Banjar Punggul has been out for 3 days."
                              data-type-id="Lampu jalan di Banjar Punggul mati sudah 3 hari."></span></span>
                    </span>
                    <span data-press class="relative flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#1A4731] text-white">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                        {!! $ripple !!}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── AI-summarised form (ticket/create) ── --}}
    <div data-scene="form" class="absolute inset-0 isolate flex flex-col bg-[#F7F5F0]">
        <div class="{{ $header }} justify-between px-4 @3xl:px-6">{!! $backLink('Back to chat', 'Kembali ke chat') !!}{!! $pillMock !!}</div>
        <div data-scroll-view class="min-h-0 flex-1 overflow-hidden">
            <div data-scroll="form" class="mx-auto max-w-2xl space-y-4 px-4 pt-5 pb-5 @3xl:pt-6">
                <div>
                    <x-t tag="p" class="text-xs font-semibold tracking-wide text-[#2A6B4B] uppercase" en="Desa Punggul · Village office" id="Desa Punggul · Kantor desa" />
                    <p class="mt-1 text-2xl font-bold tracking-[-0.02em]"><x-t en="Submit a report" id="Kirim laporan" /></p>
                </div>
                <div class="{{ $card }}">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-t tag="p" class="text-base font-bold" en="Your report" id="Laporan Anda" />
                        <span data-ai-badge class="inline-flex items-center gap-1 rounded-full bg-[#E8F0EA] px-2 py-0.5 text-[11px] font-semibold text-[#1A4731]">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.2 6.6L21 11l-6.8 2.4L12 20l-2.2-6.6L3 11l6.8-2.4z"/></svg>
                            <x-t en="AI summary" id="Ringkasan AI" />
                        </span>
                    </div>
                    <x-t tag="p" class="mt-2 text-[12.5px] leading-relaxed text-[#4A5E50]" en="Sari filled in the subject and details from your conversation. Check them, and edit or add details if needed." id="Sari sudah mengisi judul dan detail dari percakapan Anda. Periksa, lalu ubah atau tambahkan detail bila perlu." />
                    <div class="mt-4 text-sm font-semibold"><x-t en="Subject" id="Judul laporan" /> <span class="text-red-500">*</span></div>
                    <div class="{{ $field }} h-[48px] truncate">
                        <span data-type="subject" data-type-en="Street light out in Banjar Punggul" data-type-id="Lampu jalan mati di Banjar Punggul"></span>
                    </div>
                    <div class="mt-4 text-sm font-semibold"><x-t en="Details" id="Detail laporan" /> <span class="text-red-500">*</span></div>
                    <div class="{{ $field }} h-[132px] leading-relaxed @3xl:h-[104px]">
                        <span data-type="detail"
                              data-type-en="A resident reports that the street light in Banjar Punggul has been out for 3 days and needs repair by a village officer."
                              data-type-id="Warga melaporkan lampu jalan di Banjar Punggul mati sejak 3 hari lalu dan perlu diperbaiki oleh petugas desa."></span>
                    </div>
                </div>
                <div data-press class="relative flex h-12 items-center justify-center overflow-hidden rounded-full bg-[#1A4731] text-[15px] font-semibold text-white">
                    <x-t en="Send report" id="Kirim laporan" />{!! $ripple !!}
                </div>
            </div>
        </div>
    </div>

    {{-- ── Track + rate (villager/ticket-status) ── --}}
    <div data-scene="status" class="absolute inset-0 isolate flex flex-col bg-[#F7F5F0]">
        <div class="{{ $header }} justify-between px-4 @3xl:px-6">{!! $backLink('My Reports', 'Laporan Saya') !!}<span class="flex items-center gap-2">{!! $bell !!}{!! $pillMock !!}</span></div>
        <div data-scroll-view class="min-h-0 flex-1 overflow-hidden">
            <div data-scroll="status" class="mx-auto max-w-3xl space-y-4 px-4 pt-5 pb-5">
                <section class="{{ $card }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs text-gray-400"><span class="font-mono font-medium">#012</span> · 05 Nov 2026</p>
                        <span class="grid justify-items-end [&>*]:[grid-area:1/1]">
                            <span data-status="open">@include('partials.report-status', ['status' => 'open'])</span>
                            <span data-status="in_progress">@include('partials.report-status', ['status' => 'in_progress'])</span>
                            <span data-status="resolved">@include('partials.report-status', ['status' => 'resolved'])</span>
                        </span>
                    </div>
                    <x-t tag="p" class="mt-2 text-xl font-bold tracking-[-0.02em]" en="Street light out in Banjar Punggul" id="Lampu jalan mati di Banjar Punggul" />

                    <ol class="relative mt-6 grid grid-cols-4 before:absolute before:top-4 before:right-[12.5%] before:left-[12.5%] before:border-t-2 before:border-dashed before:border-[#1A4731]/25 before:content-['']">
                        <div class="absolute top-4 right-[12.5%] left-[12.5%] h-0">
                            <div data-fill class="absolute top-0 left-0 h-0.5 w-1/3 -translate-y-1/2 rounded-full bg-[#1A4731]"></div>
                        </div>
                        @foreach ($steps as $i => [$en, $id, $state])
                            <li data-step data-state="{{ $state }}" class="group relative flex flex-col items-center text-center">
                                <span class="relative z-10 flex size-8 items-center justify-center rounded-full border-2 border-gray-200 bg-white text-xs font-bold text-gray-400 shadow-[0_0_0_4px_#fff] transition-all duration-300 motion-reduce:transition-none group-data-[state=current]:scale-110 group-data-[state=current]:border-amber-500 group-data-[state=current]:bg-amber-500 group-data-[state=current]:text-white group-data-[state=done]:scale-105 group-data-[state=done]:border-[#1A4731] group-data-[state=done]:bg-[#1A4731] group-data-[state=done]:text-white">
                                    <span class="absolute inset-0 hidden rounded-full bg-amber-500/50 group-data-[state=current]:block motion-safe:animate-ping"></span>
                                    <span class="relative transition-all duration-300 motion-reduce:transition-none group-data-[state=done]:scale-50 group-data-[state=done]:opacity-0">{{ $i + 1 }}</span>
                                    <svg class="absolute scale-50 opacity-0 transition-all duration-300 motion-reduce:transition-none group-data-[state=done]:scale-100 group-data-[state=done]:opacity-100" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <x-t class="mt-2 px-1 text-[11px] leading-tight text-gray-400 group-data-[state=current]:font-semibold group-data-[state=current]:text-amber-700 group-data-[state=done]:font-semibold group-data-[state=done]:text-[#0F1A12] @3xl:text-xs" :en="$en" :id="$id" />
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section data-resolution class="rounded-2xl border border-[#1A4731]/15 bg-[#E8F0EA] p-4 @3xl:p-5">
                    <div class="flex items-center gap-2 text-[#1A4731]">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
                        <x-t tag="p" class="text-base font-bold" en="How it was resolved" id="Tindakan penyelesaian" />
                    </div>
                    <x-t tag="p" class="mt-2.5 rounded-xl bg-white px-4 py-3 text-sm leading-relaxed" en="The lamp was replaced and the street light is working again." id="Lampu sudah diganti dan lampu jalan kembali menyala." />
                </section>

                {{-- Rating form and the saved rating share one grid cell, so the
                     page height doesn't jump when one replaces the other --}}
                <div data-rating class="grid [&>*]:[grid-area:1/1]">
                    <section data-rate-form class="{{ $card }}">
                        <x-t tag="p" class="text-base font-bold" en="How satisfied are you with the resolution?" id="Seberapa puas Anda dengan penyelesaian ini?" />
                        <div class="mt-3 flex gap-1.5 text-[32px] leading-none text-gray-300">
                            @for ($i = 0; $i < 5; $i++)<span data-star>★</span>@endfor
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-3">
                            <span data-type="comment" class="min-w-0 text-sm text-[#4A5E50] italic" data-type-en="Fixed quickly, thank you!" data-type-id="Cepat ditangani, terima kasih!"></span>
                            <span data-press data-rate-submit class="relative shrink-0 overflow-hidden rounded-full bg-[#1A4731] px-4 py-2 text-[13px] font-semibold text-white">
                                <x-t en="Submit rating" id="Kirim penilaian" />{!! $ripple !!}
                            </span>
                        </div>
                    </section>
                    <section data-rated class="{{ $card }}">
                        <x-t tag="p" class="text-base font-bold" en="Your rating" id="Penilaian Anda" />
                        <p class="mt-2 flex items-center gap-2"><span class="text-2xl tracking-wider text-amber-400">★★★★★</span><span class="text-sm font-semibold">5/5</span></p>
                        <p class="mt-1.5 text-sm text-[#4A5E50] italic">"<x-t en="Fixed quickly, thank you!" id="Cepat ditangani, terima kasih!" />"</p>
                    </section>
                </div>
            </div>
        </div>
    </div>
</div>
