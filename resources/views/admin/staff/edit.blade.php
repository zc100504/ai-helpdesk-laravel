@extends('layouts.staff', ['width' => 'max-w-xl', 'back' => [route('admin.staff.index'), 'Kelola Staf']])

@section('title', 'Ubah Staf: ' . $user->name)

@section('content')
<div class="mb-6 flex flex-wrap items-center gap-3">
    <h1 class="bd-h1">{{ $lang === 'en' ? 'Edit Staff' : 'Ubah Staf' }} — {{ $user->name }}</h1>
    @unless ($user->isActive())
        <span class="bd-badge bd-tone-gray"><span class="bd-dot"></span>Nonaktif</span>
    @endunless
</div>

<div class="space-y-5">
    <form method="POST" action="{{ route('admin.staff.update', $user) }}" class="bd-card space-y-5">
        @csrf
        @method('PUT')

        <div class="bd-alert bd-alert-info">
            <svg class="mt-0.5 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            <span>Mengganti bagian langsung mengubah laporan yang bisa dilihat staf ini.</span>
        </div>

        {{-- Shown when the department differs from the saved one (live via JS,
             or after a failed submit that kept the changed value) --}}
        <div id="dept-warning" class="bd-alert bd-alert-warning" @if (old('department', $user->department) === $user->department) hidden @endif>
            <svg class="mt-0.5 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/></svg>
            <span>
                Memindahkan {{ $user->name }} dari <strong>{{ $user->department }}</strong>:
                ia tidak lagi bisa membuka laporan bagian tersebut — termasuk yang sedang
                ditanganinya — dan akan melihat laporan bagian yang baru.
            </span>
        </div>

        <div>
            <label class="bd-label" for="name">Nama Lengkap</label>
            <input type="text" id="name" name="name" required class="bd-input @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}">
            @error('name') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="bd-label" for="email">Email</label>
            <p class="bd-hint">Dipakai untuk masuk ke portal admin — beri tahu staf jika Anda mengubahnya.</p>
            <input type="email" id="email" name="email" required class="bd-input @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}">
            @error('email') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="bd-label" for="phone">No. HP</label>
            <p class="bd-hint">Untuk menghubungi staf ini.</p>
            <input type="tel" id="phone" name="phone" required placeholder="08xxxxxxxxxx" class="bd-input @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}">
            @error('phone') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="bd-label" for="department">Bagian</label>
                <select name="department" id="department" data-original="{{ $user->department }}" required class="bd-input @error('department') is-invalid @enderror">
                    @foreach ($departments as $dept)
                        <option value="{{ $dept }}" @selected(old('department', $user->department) === $dept)>{{ $dept }}</option>
                    @endforeach
                </select>
                @error('department') <p class="bd-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="bd-label" for="role">Peran</label>
                <select name="role" id="role" required class="bd-input @error('role') is-invalid @enderror">
                    <option value="pic" @selected(old('role', $user->role) === 'pic')>Staf PIC</option>
                    <option value="kepala_desa" @selected(old('role', $user->role) === 'kepala_desa')>Kepala Desa</option>
                </select>
                @error('role') <p class="bd-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="bd-hint -mt-2">Kepala Desa menerima semua laporan Darurat dan harus berada di bagian Kepala Desa. Staf PIC melihat laporan untuk bagiannya.</p>
        @include('admin.staff.partials.kepala-handover')

        <div class="border-t border-line-soft pt-5">
            <label class="bd-label" for="password">Kata Sandi Baru</label>
            <p class="bd-hint">Opsional. Jika diganti, staf akan dikeluarkan dari semua perangkat.</p>
            <input type="password" id="password" name="password" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengganti"
                   class="bd-input @error('password') is-invalid @enderror">
            @error('password') <p class="bd-error">{{ $message }}</p> @enderror
        </div>
        <div id="password-confirm-group" hidden>
            <label class="bd-label" for="password_confirmation">Ulangi Kata Sandi Baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="bd-input">
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button type="submit" class="bd-btn bd-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.staff.index') }}" class="bd-btn bd-btn-ghost">Batal</a>
        </div>
    </form>

    {{-- Admin password reset (forgotten passwords) --}}
    <form method="POST" action="{{ route('admin.staff.reset-password', $user) }}" class="bd-card space-y-5"
          onsubmit="return confirm(@js('Atur ulang kata sandi untuk ' . $user->name . '?'))">
        @csrf
        <div>
            <h2 class="bd-card-title">{{ $lang === 'en' ? 'Reset Password' : 'Atur Ulang Kata Sandi' }}</h2>
            <p class="bd-card-sub">Gunakan ini jika staf lupa kata sandinya. Staf akan dikeluarkan dari semua perangkat.</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="bd-label" for="reset_password">Kata Sandi Baru</label>
                <input type="password" id="reset_password" name="password" minlength="8" autocomplete="new-password" required
                       class="bd-input {{ $errors->resetPassword->has('password') ? 'is-invalid' : '' }}">
                @error('password', 'resetPassword') <p class="bd-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="bd-label" for="reset_password_confirmation">Ulangi Kata Sandi</label>
                <input type="password" id="reset_password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required class="bd-input">
            </div>
        </div>
        <button type="submit" class="bd-btn bd-btn-warning">Atur Ulang Kata Sandi</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Department-change warning
    const dept    = document.getElementById('department');
    const warning = document.getElementById('dept-warning');
    dept.addEventListener('change', () => {
        warning.hidden = dept.value === dept.dataset.original;
    });

    // Kepala Desa role ⇔ Kepala Desa department (also enforced server-side)
    const role = document.getElementById('role');
    role.addEventListener('change', () => {
        if (role.value === 'kepala_desa') {
            dept.value = 'Kepala Desa';
            dept.dispatchEvent(new Event('change'));
        }
    });

    // Confirm field only when a new password is being set
    const password = document.getElementById('password');
    const confirmGroup = document.getElementById('password-confirm-group');
    const confirmInput = document.getElementById('password_confirmation');
    const toggleConfirm = () => {
        const show = password.value.length > 0;
        confirmGroup.hidden = !show;
        confirmInput.required = show;
        if (!show) confirmInput.value = '';
    };
    password.addEventListener('input', toggleConfirm);
    toggleConfirm();
})();
</script>
@endpush
