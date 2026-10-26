@extends('layouts.account')

@section('title', 'Pengaturan')

@php
    // 16px on mobile so iOS doesn't zoom into the field
    $field = fn ($name) => 'mt-2 block w-full rounded-xl border bg-white dark:bg-[#161E1A] px-4 py-3 text-base text-[#0F1A12] dark:text-[#E6ECE8] outline-none transition placeholder:text-gray-400 dark:placeholder:text-[#6F8277] focus:ring-4 sm:text-[15px] '
        . ($errors->has($name) ? 'border-red-400 focus:border-red-400 focus:ring-red-100 dark:focus:ring-red-500/20' : 'border-gray-300 hover:border-gray-400 dark:border-white/20 dark:hover:border-white/30 focus:border-[#1A4731] dark:focus:border-[#8FD3AC] focus:ring-[#1A4731]/10 dark:focus:ring-[#8FD3AC]/15');
    $label = 'block text-sm font-semibold text-[#0F1A12] dark:text-[#E6ECE8]';
    $hint  = 'mt-1 text-[12.5px] leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]';
    $err   = 'mt-1.5 text-[12.5px] text-red-600 dark:text-red-400';
    $card  = 'rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] p-5 shadow-[0_1px_2px_rgba(15,26,18,0.04)] sm:p-7';
    $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';

    // Selectable option card: radio (peer) or lang toggle (.active)
    $option = 'flex w-full cursor-pointer flex-col gap-2.5 rounded-xl border border-gray-200 dark:border-white/10 p-2.5 text-left transition-colors hover:border-[#1A4731]/40 dark:hover:border-[#8FD3AC]/40';
    $chosen = 'peer-checked:border-[#1A4731] dark:peer-checked:border-[#8FD3AC] peer-checked:ring-2 peer-checked:ring-[#1A4731]/15 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#2A6B4B]';

    // Mini previews keep their own colours in either theme (inline styles,
    // so they aren't touched by dark: classes)
    $previews = [
        'light'  => ['Light', 'Terang', '<div class="h-full w-full" style="background:#F7F5F0"><div class="m-2 h-2 w-2/3 rounded-full" style="background:#1A4731"></div><div class="mx-2 h-1.5 w-1/2 rounded-full" style="background:#D6DDD8"></div></div>'],
        'dark'   => ['Dark', 'Gelap', '<div class="h-full w-full" style="background:#0F1512"><div class="m-2 h-2 w-2/3 rounded-full" style="background:#8FD3AC"></div><div class="mx-2 h-1.5 w-1/2 rounded-full" style="background:#2A3530"></div></div>'],
        'system' => ['System', 'Sistem', '<div class="flex h-full w-full"><div class="w-1/2" style="background:#F7F5F0"><div class="m-2 h-2 w-3/4 rounded-full" style="background:#1A4731"></div></div><div class="w-1/2" style="background:#0F1512"><div class="m-2 h-2 w-3/4 rounded-full" style="background:#8FD3AC"></div></div></div>'],
    ];
@endphp

@section('page')
    {{-- ── Appearance (per browser, partials/theme-init) ── --}}
    <section class="{{ $card }}">
        <x-t tag="h2" class="text-base font-bold" en="Appearance" id="Tampilan" />
        <x-t tag="p" class="{{ $hint }}" en="Choose how Sari looks on this device. System follows your phone or computer setting."
             id="Pilih tampilan Sari di perangkat ini. Sistem mengikuti pengaturan HP atau komputer Anda." />

        <fieldset class="mt-5 grid grid-cols-3 gap-3">
            <legend class="sr-only">Tema</legend>
            @foreach ($previews as $value => [$en, $id, $preview])
                <label class="block">
                    <input type="radio" name="theme" value="{{ $value }}" class="peer sr-only" data-theme-option>
                    <span class="{{ $option }} {{ $chosen }}">
                        <span class="block h-14 overflow-hidden rounded-lg border border-black/5">{!! $preview !!}</span>
                        <x-t class="px-0.5 text-[13px] font-medium" :en="$en" :id="$id" />
                    </span>
                </label>
            @endforeach
        </fieldset>
    </section>

    {{-- ── Language (same hooks as the EN/ID pill: lang.js + lang-sync.js) ── --}}
    <section class="{{ $card }}">
        <x-t tag="h2" class="text-base font-bold" en="Language" id="Bahasa" />
        <x-t tag="p" class="{{ $hint }}" en="Language for menus and Sari's interface. Sari replies in the language you write in."
             id="Bahasa untuk menu dan tampilan. Sari membalas dalam bahasa yang Anda gunakan." />

        <div role="group" aria-label="Bahasa" class="mt-5 grid gap-3 sm:grid-cols-2">
            @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $code => $name)
                <button type="button" data-lang-toggle="{{ $code }}"
                        class="group/opt flex items-center justify-between rounded-xl border border-gray-200 dark:border-white/10 px-4 py-3 text-left text-sm font-medium transition-colors hover:border-[#1A4731]/40 dark:hover:border-[#8FD3AC]/40 [&.active]:border-[#1A4731] dark:[&.active]:border-[#8FD3AC] [&.active]:ring-2 [&.active]:ring-[#1A4731]/15 {{ $code === 'id' ? 'lang-id' : '' }} {{ app()->getLocale() === $code ? 'active' : '' }} {{ $focus }}">
                    {{ $name }}
                    <span class="flex size-5 items-center justify-center rounded-full border border-gray-200 dark:border-white/10 text-white group-[.active]/opt:border-[#1A4731] group-[.active]/opt:bg-[#1A4731]">
                        <svg class="hidden group-[.active]/opt:block" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                    </span>
                </button>
            @endforeach
        </div>
    </section>

    {{-- ── Security ── --}}
    <form method="POST" action="{{ route('settings.password') }}" novalidate class="{{ $card }}">
        @csrf
        @method('PUT')

        <x-t tag="h2" class="text-base font-bold" en="Change password" id="Ubah kata sandi" />
        <x-t tag="p" class="{{ $hint }}" en="You'll stay signed in here; other devices will be signed out."
             id="Anda tetap masuk di sini; perangkat lain akan dikeluarkan." />

        <div class="mt-6 space-y-5">
            <div>
                <label for="current_password" class="{{ $label }}"><x-t en="Current password" id="Kata sandi saat ini" /></label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required
                       class="{{ $field('current_password') }}">
                @error('current_password') <p class="{{ $err }}">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="{{ $label }}"><x-t en="New password" id="Kata sandi baru" /></label>
                    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required
                           class="{{ $field('password') }}">
                    @error('password') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    @unless ($errors->has('password'))
                        <x-t tag="p" class="{{ $hint }}" en="At least 8 characters." id="Minimal 8 karakter." />
                    @endunless
                </div>
                <div>
                    <label for="password_confirmation" class="{{ $label }}"><x-t en="Confirm new password" id="Ulangi kata sandi baru" /></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required
                           class="{{ $field('password_confirmation') }}">
                </div>
            </div>
        </div>

        <div class="mt-7 flex justify-end">
            <button type="submit" class="h-11 rounded-full bg-[#1A4731] px-6 text-sm font-semibold text-white transition-colors hover:bg-[#2A6B4B] {{ $focus }}">
                <x-t en="Change password" id="Ubah kata sandi" />
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
// Theme cards ↔ partials/theme-init (applies instantly, saved per browser)
document.querySelectorAll('[data-theme-option]').forEach(function (radio) {
    radio.checked = radio.value === window.bdTheme();
    radio.addEventListener('change', function () { window.bdSetTheme(radio.value); });
});
</script>
@endpush
