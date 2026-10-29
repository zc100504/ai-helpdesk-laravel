@extends('layouts.staff')

@section('title', 'Kelola Warga')

@section('content')
<div class="mb-6">
    <h1 class="bd-h1">{{ $lang === 'en' ? 'Manage Villagers' : 'Kelola Warga' }}</h1>
    <p class="bd-subtitle">Akun warga yang terdaftar. Untuk akun staf, buka <a href="{{ route('admin.staff.index') }}" class="bd-link inline-flex items-center gap-1">Kelola Staf @include('partials.icon', ['name' => 'chevron-right', 'size' => 14, 'stroke' => 2.4])</a></p>
</div>

<form method="GET" action="{{ route('admin.users.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-3">
    <div class="flex min-w-0 flex-1 gap-2 sm:max-w-md">
        <input type="search" name="search" value="{{ $search }}" class="bd-input"
               placeholder="Cari nama, no. HP, atau email" aria-label="Cari warga">
        <button type="submit" class="bd-btn bd-btn-primary">Cari</button>
    </div>
    <span class="text-[13px] text-muted">{{ $users->total() }} akun warga{{ $search !== '' ? ' ditemukan' : '' }}</span>
</form>

<div class="bd-card overflow-hidden !p-0">
    @if ($users->isEmpty())
        <div class="px-6 py-14 text-center">
            <h3 class="font-bold">Warga tidak ditemukan</h3>
            <p class="mt-1 text-sm text-muted">
                @if ($search !== '')
                    Tidak ada yang cocok dengan “{{ $search }}”. <a href="{{ route('admin.users.index') }}" class="bd-link">Hapus pencarian</a>
                @else
                    Belum ada akun warga yang terdaftar.
                @endif
            </p>
        </div>
    @else
        <table class="bd-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>No. HP</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $member)
                    <tr class="{{ $member->isActive() ? '' : 'opacity-60' }}">
                        <td data-label="Nama" class="font-semibold">
                            <span class="flex items-center gap-2.5">
                                <span class="hidden size-8 shrink-0 items-center justify-center rounded-full bg-sage text-xs font-bold text-brand md:flex">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                                {{ $member->name }}
                            </span>
                        </td>
                        <td data-label="No. HP" class="font-mono text-[13px]">{{ $member->phone ?? '—' }}</td>
                        <td data-label="Email" class="text-muted">{{ $member->email ?? '—' }}</td>
                        <td data-label="Status">
                            @if ($member->isActive())
                                <span class="bd-badge bd-tone-green"><span class="bd-dot"></span>Aktif</span>
                            @else
                                <span class="bd-badge bd-tone-gray" title="Sejak {{ $member->deactivated_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}"><span class="bd-dot"></span>Tidak aktif</span>
                            @endif
                        </td>
                        <td data-label="">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.users.edit', $member) }}" class="bd-btn bd-btn-secondary bd-btn-sm">Ubah</a>
                                @if ($member->isActive())
                                    <form method="POST" action="{{ route('admin.users.deactivate', $member) }}"
                                          onsubmit="return confirm(@js('Nonaktifkan ' . $member->name . '? Ia akan dikeluarkan dan tidak bisa masuk lagi. Laporan dan percakapannya tetap tersimpan, dan akun bisa diaktifkan kembali kapan saja.'))">
                                        @csrf
                                        <button type="submit" class="bd-btn bd-btn-danger bd-btn-sm">Nonaktifkan</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.users.reactivate', $member) }}">
                                        @csrf
                                        <button type="submit" class="bd-btn bd-btn-ghost bd-btn-sm border border-[#1A4731]/20 dark:border-[#8FD3AC]/20">Aktifkan kembali</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@include('partials.staff-pager', ['paginator' => $users])
@endsection
