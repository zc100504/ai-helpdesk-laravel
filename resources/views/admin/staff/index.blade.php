@extends('layouts.staff')

@section('title', 'Kelola Staf')

@section('content')
@php
    $deptOrder = ['Kepala Desa', 'Sekretaris Desa', 'Kasi Pelayanan', 'Kasi Pemerintahan', 'Kasi Kesejahteraan'];
    $grouped = $staff->groupBy('department');
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="bd-h1">{{ $lang === 'en' ? 'Staff Management' : 'Kelola Staf' }}</h1>
        <p class="bd-subtitle">{{ $staff->count() }} akun staf</p>
    </div>
    <a href="{{ route('admin.staff.create') }}" class="bd-btn bd-btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Tambah Staf
    </a>
</div>

<div class="bd-card overflow-hidden !p-0">
    @if ($staff->isEmpty())
        <div class="px-6 py-14 text-center">
            <h3 class="font-bold">Belum ada akun staf</h3>
            <p class="mt-1 text-sm text-muted">Tambahkan staf pertama Anda.</p>
        </div>
    @else
        <table class="bd-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th>No. HP</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($deptOrder as $dept)
                    @continue(! $grouped->has($dept))
                    <tr class="!block !border-0 !p-0 hover:!bg-transparent md:!table-row">
                        <td colspan="6" class="!block bg-page !py-2 !text-left text-[11px] font-bold tracking-wide text-brand uppercase before:!content-none md:!table-cell">{{ $dept }}</td>
                    </tr>
                    @foreach ($grouped[$dept] as $member)
                        <tr class="{{ $member->isActive() ? '' : 'opacity-60' }}">
                            <td data-label="Nama" class="font-semibold">{{ $member->name }}</td>
                            <td data-label="Peran">
                                <span class="bd-badge {{ $member->role === 'kepala_desa' ? 'bd-tone-green' : 'bd-tone-amber' }}">{{ $member->role === 'kepala_desa' ? 'Kepala Desa' : 'Staf PIC' }}</span>
                            </td>
                            <td data-label="No. HP" class="font-mono text-[13px]">{{ $member->phone }}</td>
                            <td data-label="Email" class="text-muted">{{ $member->email ?? '—' }}</td>
                            <td data-label="Status">
                                @if ($member->isActive())
                                    <span class="bd-badge bd-tone-green"><span class="bd-dot"></span>Aktif</span>
                                @else
                                    <span class="bd-badge bd-tone-gray" title="Sejak {{ $member->deactivated_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}"><span class="bd-dot"></span>Tidak aktif</span>
                                @endif
                            </td>
                            <td data-label="">
                                @if ($member->id !== auth()->id())
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.staff.edit', $member) }}" class="bd-btn bd-btn-secondary bd-btn-sm">Ubah</a>
                                        @if ($member->isActive())
                                            <form method="POST" action="{{ route('admin.staff.deactivate', $member) }}"
                                                  onsubmit="return confirm(@js('Nonaktifkan ' . $member->name . '? Ia akan dikeluarkan dan tidak bisa masuk lagi. Riwayat laporannya tetap tersimpan, dan akun bisa diaktifkan kembali kapan saja.'))">
                                                @csrf
                                                <button type="submit" class="bd-btn bd-btn-danger bd-btn-sm">Nonaktifkan</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.staff.reactivate', $member) }}">
                                                @csrf
                                                <button type="submit" class="bd-btn bd-btn-ghost bd-btn-sm border border-[#1A4731]/20 dark:border-[#8FD3AC]/20">Aktifkan kembali</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
