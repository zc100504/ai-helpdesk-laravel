@extends('layouts.staff')

@section('title', 'Log Aktivitas')

@section('content')
@php
    $actionLabels = [
        'ticket.approved'         => 'Saran AI disetujui',
        'ticket.overridden'       => 'Saran AI diubah admin',
        'ticket.resolved'         => 'Laporan diselesaikan',
        'ticket.status_updated'   => 'Status laporan diubah',
        'ticket.sla_updated'      => 'Batas waktu diubah',
        'ticket.walkin_created'   => 'Laporan langsung dibuat',
        'ticket.account_linked'   => 'Laporan ditautkan ke akun warga',
        'ticket.account_unlinked' => 'Tautan akun warga dilepas',
        'tickets.exported'        => 'Laporan diekspor (CSV)',
        'staff.created'           => 'Akun staf dibuat',
        'staff.deleted'           => 'Akun staf dihapus',
        'staff.updated'           => 'Akun staf diubah',
        'staff.password_reset'    => 'Kata sandi staf diatur ulang',
        'staff.deactivated'       => 'Akun staf dinonaktifkan',
        'staff.reactivated'       => 'Akun staf diaktifkan kembali',
        'user.updated'            => 'Akun warga diubah',
        'user.password_reset'     => 'Kata sandi warga diatur ulang',
        'user.deleted'            => 'Akun warga dihapus',
        'user.deactivated'        => 'Akun warga dinonaktifkan',
        'user.reactivated'        => 'Akun warga diaktifkan kembali',
        'profile.updated'         => 'Profil diubah',
        'password.changed'        => 'Kata sandi diganti',
        'password.reset'          => 'Kata sandi diatur ulang (lupa kata sandi)',
        'knowledge.synced'        => 'Referensi Sari diperbarui',
        'ml.retrain_started'      => 'Pelatihan ulang AI dimulai',
        'ml.retrain_auto'         => 'Pelatihan ulang AI otomatis',
    ];
    // Stored as the model's class name (AuditLog::log)
    $targetLabels = [
        'Ticket'       => 'Laporan',
        'User'         => 'Akun',
        'MlPrediction' => 'Saran AI',
        'Conversation' => 'Percakapan',
    ];
@endphp

<div class="mb-6">
    <h1 class="bd-h1">{{ $lang === 'en' ? 'Audit Logs' : 'Log Aktivitas' }}</h1>
    <p class="bd-subtitle">{{ $logs->total() }} aktivitas tercatat</p>
</div>

<div class="bd-card overflow-hidden !p-0">
    @if ($logs->isEmpty())
        <div class="px-6 py-14 text-center">
            <h3 class="font-bold">Belum ada aktivitas tercatat</h3>
            <p class="mt-1 text-sm text-muted">Setiap tindakan admin dan staf akan muncul di sini.</p>
        </div>
    @else
        <table class="bd-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Oleh</th>
                    <th>Aktivitas</th>
                    <th>Data</th>
                    <th>Alamat IP</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td data-label="Waktu" class="whitespace-nowrap text-muted">{{ $log->created_at->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                        <td data-label="Oleh" class="font-semibold">{{ $log->user->name ?? '—' }}</td>
                        <td data-label="Aktivitas">{{ $actionLabels[$log->action] ?? $log->action }}</td>
                        <td data-label="Data" class="text-muted">
                            {{ $log->target_type ? ($targetLabels[$log->target_type] ?? $log->target_type) : '—' }}{{ $log->target_id ? ' #' . $log->target_id : '' }}
                        </td>
                        <td data-label="Alamat IP" class="font-mono text-xs text-faint">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@include('partials.staff-pager', ['paginator' => $logs])
@endsection
