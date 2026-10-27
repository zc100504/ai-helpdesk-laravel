{{--
    Status / priority / AI-suggestion pill for staff pages (layouts/staff).
    Usage: @include('partials.staff-badge', ['type' => 'status'|'priority'|'ml', 'value' => ...])
    Status tones match the villager pill (partials/report-status).
--}}
@php
    [$label, $tone] = match ($type) {
        'status' => [
            'open'         => ['Belum ditangani', 'bd-tone-amber'],
            'in_progress'  => ['Sedang ditangani', 'bd-tone-sky'],
            'Ditangguhkan' => ['Ditangguhkan', 'bd-tone-rose'],
            'resolved'     => ['Selesai', 'bd-tone-green'],
            'closed'       => ['Ditutup', 'bd-tone-gray'],
        ][$value] ?? [ucfirst(str_replace('_', ' ', $value)), 'bd-tone-gray'],
        'priority' => [
            'darurat' => ['Darurat', 'bd-tone-red'],
            'tinggi'  => ['Tinggi', 'bd-tone-orange'],
            'sedang'  => ['Sedang', 'bd-tone-sky'],
            'rendah'  => ['Rendah', 'bd-tone-gray'],
        ][$value] ?? [ucfirst((string) $value), 'bd-tone-gray'],
        'ml' => [
            'pending'    => ['Menunggu tinjauan', 'bd-tone-amber'],
            'approved'   => ['Disetujui', 'bd-tone-green'],
            'overridden' => ['Diubah admin', 'bd-tone-violet'],
        ][$value] ?? [ucfirst((string) $value), 'bd-tone-gray'],
    };
@endphp
<span class="bd-badge {{ $tone }}"><span class="bd-dot" aria-hidden="true"></span>{{ $label }}</span>
