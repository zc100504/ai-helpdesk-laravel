@extends('layouts.staff', ['width' => 'max-w-xl', 'back' => [route('admin.users.index'), 'Kelola Warga']])

@section('title', 'Ubah Warga: ' . $user->name)

@section('content')
<div class="mb-6 flex flex-wrap items-center gap-3">
    <h1 class="bd-h1">{{ $lang === 'en' ? 'Edit Villager' : 'Ubah Warga' }} — {{ $user->name }}</h1>
    <span class="bd-badge bd-tone-green">Warga</span>
    @unless ($user->isActive())
        <span class="bd-badge bd-tone-gray"><span class="bd-dot"></span>Nonaktif</span>
    @endunless
</div>

<div class="space-y-5">
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="bd-card space-y-5">
        @csrf
        @method('PUT')
        <h2 class="bd-card-title">{{ $lang === 'en' ? 'Basic Information' : 'Data Dasar' }}</h2>

        <div>
            <label class="bd-label" for="name">Nama Lengkap</label>
            <input type="text" id="name" name="name" maxlength="255" required class="bd-input @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}">
            @error('name') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="bd-label" for="phone">No. HP</label>
            <p class="bd-hint">Dipakai untuk masuk (wajib isi no. HP atau email). Laporan warga terikat ke akunnya, jadi mengganti nomor tidak memengaruhi Laporan Saya.</p>
            <input type="tel" id="phone" name="phone" maxlength="20" placeholder="08xxxxxxxxxx" class="bd-input @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}">
            @error('phone') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="bd-label" for="email">Email</label>
            <p class="bd-hint">Opsional jika no. HP sudah diisi. Diperlukan agar warga bisa memakai Lupa Kata Sandi.</p>
            <input type="email" id="email" name="email" maxlength="255" class="bd-input @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}">
            @error('email') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button type="submit" class="bd-btn bd-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.users.index') }}" class="bd-btn bd-btn-ghost">Batal</a>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="bd-card space-y-5"
          onsubmit="return confirm(@js('Atur ulang kata sandi untuk ' . $user->name . '?'))">
        @csrf
        <div>
            <h2 class="bd-card-title">{{ $lang === 'en' ? 'Reset Password' : 'Atur Ulang Kata Sandi' }}</h2>
            <p class="bd-card-sub">Warga ini akan dikeluarkan dari semua perangkat.</p>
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
