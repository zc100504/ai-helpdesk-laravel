@extends('layouts.account')

@section('title', 'Profil')

@php
    // 16px on mobile so iOS doesn't zoom into the field
    $field = fn ($name) => 'mt-2 block w-full rounded-xl border bg-white dark:bg-[#161E1A] px-4 py-3 text-base text-[#0F1A12] dark:text-[#E6ECE8] outline-none transition placeholder:text-gray-400 dark:placeholder:text-[#6F8277] focus:ring-4 sm:text-[15px] '
        . ($errors->has($name) ? 'border-red-400 focus:border-red-400 focus:ring-red-100 dark:focus:ring-red-500/20' : 'border-gray-300 hover:border-gray-400 dark:border-white/20 dark:hover:border-white/30 focus:border-[#1A4731] dark:focus:border-[#8FD3AC] focus:ring-[#1A4731]/10 dark:focus:ring-[#8FD3AC]/15');
    $label = 'block text-sm font-semibold text-[#0F1A12] dark:text-[#E6ECE8]';
    $hint  = 'mt-1 text-[12.5px] leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]';
    $err   = 'mt-1.5 text-[12.5px] text-red-600 dark:text-red-400';
    $card  = 'rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#161E1A] p-5 shadow-[0_1px_2px_rgba(15,26,18,0.04)] sm:p-7';
    $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';

    // Password box starts open after a failed save that needed it
    $askPassword = $errors->has('current_password')
        || old('phone', $user->phone) !== $user->phone
        || old('email', $user->email) !== $user->email;
@endphp

@section('page')
    <form id="profileForm" method="POST" action="{{ route('profile.update') }}" novalidate class="{{ $card }}">
        @csrf
        @method('PUT')

        <x-t tag="h2" class="text-base font-bold" en="Personal information" id="Informasi pribadi" />
        <x-t tag="p" class="{{ $hint }}" en="Village staff see this name and contact on your reports."
             id="Petugas desa melihat nama dan kontak ini pada laporan Anda." />

        <div class="mt-6 space-y-5">
            <div>
                <label for="name" class="{{ $label }}"><x-t en="Full name" id="Nama lengkap" /> <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" maxlength="255" autocomplete="name" required
                       class="{{ $field('name') }}" value="{{ old('name', $user->name) }}">
                @error('name') <p class="{{ $err }}">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="phone" class="{{ $label }}"><x-t en="Phone number" id="Nomor HP" /></label>
                    <input type="tel" id="phone" name="phone" maxlength="15" autocomplete="tel" inputmode="numeric"
                           data-original="{{ $user->phone }}" placeholder="081234567890"
                           class="{{ $field('phone') }}" value="{{ old('phone', $user->phone) }}">
                    @error('phone') <p class="{{ $err }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="{{ $label }}"><x-t en="Email" id="Email" /> <x-t class="font-normal text-gray-400 dark:text-[#6F8277]" en="(optional)" id="(opsional)" /></label>
                    <input type="email" id="email" name="email" maxlength="255" autocomplete="email"
                           data-original="{{ $user->email }}" placeholder="nama@contoh.com"
                           class="{{ $field('email') }}" value="{{ old('email', $user->email) }}">
                    @error('email') <p class="{{ $err }}">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex gap-2.5 rounded-xl bg-[#F7F5F0] dark:bg-[#0F1512] px-4 py-3 text-[12.5px] leading-relaxed text-[#4A5E50] dark:text-[#9AAEA1]">
                <svg class="mt-0.5 shrink-0 text-[#2A6B4B] dark:text-[#8FD3AC]" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                <x-t en="Your reports are linked to your phone number. If you change it, your existing reports move to the new number."
                     id="Laporan Anda terhubung dengan nomor HP Anda. Jika diubah, laporan yang sudah ada ikut pindah ke nomor baru." />
            </div>

            {{-- Shown once phone/email differ from what's saved --}}
            <div id="passwordConfirm" @unless ($askPassword) hidden @endunless>
                <label for="current_password" class="{{ $label }}"><x-t en="Current password" id="Kata sandi saat ini" /> <span class="text-red-500">*</span></label>
                <x-t tag="p" class="{{ $hint }}" en="Needed to change your phone number or email."
                     id="Diperlukan untuk mengubah nomor HP atau email." />
                <input type="password" id="current_password" name="current_password" autocomplete="current-password"
                       class="{{ $field('current_password') }}">
                @error('current_password') <p class="{{ $err }}">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="mt-7 flex justify-end">
            <button type="submit" class="h-11 rounded-full bg-[#1A4731] px-6 text-sm font-semibold text-white transition-colors hover:bg-[#2A6B4B] {{ $focus }}">
                <x-t en="Save changes" id="Simpan perubahan" />
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
// Ask for the current password only when a login identifier changes
(function () {
    var box = document.getElementById('passwordConfirm');
    var fields = document.querySelectorAll('#profileForm [data-original]');
    function check() {
        var changed = Array.prototype.some.call(fields, function (f) { return f.value.trim() !== f.dataset.original; });
        if (changed) box.hidden = false;
    }
    fields.forEach(function (f) { f.addEventListener('input', check); });
})();
</script>
@endpush
