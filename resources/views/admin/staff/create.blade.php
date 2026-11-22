@extends('layouts.staff', ['width' => 'max-w-xl', 'back' => [route('admin.staff.index'), 'Kelola Staf']])

@section('title', 'Tambah Akun Staf')

@section('content')
<h1 class="bd-h1 mb-6">{{ $lang === 'en' ? 'Add Staff Account' : 'Tambah Akun Staf' }}</h1>

<form method="POST" action="{{ route('admin.staff.store') }}" class="bd-card space-y-5">
    @csrf

    <div>
        <label class="bd-label" for="name">Nama Lengkap</label>
        <input type="text" id="name" name="name" required class="bd-input @error('name') is-invalid @enderror" value="{{ old('name') }}">
        @error('name') <p class="bd-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="bd-label" for="email">Email</label>
        <p class="bd-hint">Dipakai untuk masuk ke portal admin.</p>
        <input type="email" id="email" name="email" required class="bd-input @error('email') is-invalid @enderror" value="{{ old('email') }}">
        @error('email') <p class="bd-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="bd-label" for="phone">No. HP</label>
        <p class="bd-hint">Untuk menghubungi staf ini.</p>
        <input type="tel" id="phone" name="phone" required placeholder="08xxxxxxxxxx" class="bd-input @error('phone') is-invalid @enderror" value="{{ old('phone') }}">
        @error('phone') <p class="bd-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="bd-label" for="department">Bagian</label>
            <select name="department" id="department" required class="bd-input @error('department') is-invalid @enderror">
                <option value="">Pilih bagian...</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept }}" @selected(old('department') === $dept)>{{ $dept }}</option>
                @endforeach
            </select>
            @error('department') <p class="bd-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="bd-label" for="role">Peran</label>
            <select name="role" id="role" required class="bd-input @error('role') is-invalid @enderror">
                <option value="pic" @selected(old('role') === 'pic')>Staf PIC</option>
                <option value="kepala_desa" @selected(old('role') === 'kepala_desa')>Kepala Desa</option>
            </select>
            @error('role') <p class="bd-error">{{ $message }}</p> @enderror
        </div>
    </div>
    <p class="bd-hint -mt-2">Kepala Desa menerima semua laporan Darurat. Staf PIC melihat laporan untuk bagiannya.</p>
    @include('admin.staff.partials.kepala-handover')

    <div class="grid gap-5 border-t border-line-soft pt-5 sm:grid-cols-2">
        <div>
            <label class="bd-label" for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" required autocomplete="new-password" class="bd-input @error('password') is-invalid @enderror">
            @error('password') <p class="bd-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="bd-label" for="password_confirmation">Ulangi Kata Sandi</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="bd-input">
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3 pt-1">
        <button type="submit" class="bd-btn bd-btn-primary">Buat Akun</button>
        <a href="{{ route('admin.staff.index') }}" class="bd-btn bd-btn-ghost">Batal</a>
    </div>
</form>
@endsection
