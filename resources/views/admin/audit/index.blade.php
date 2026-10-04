<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Audit Logs — Admin Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

<div class="admin-layout">
    @include('admin.partials.sidebar')

    <main class="admin-main">
    <div class="admin-content">

    {{-- ── Page header ── --}}
    <div class="page-header">
        <div>
            <h1>Audit Logs</h1>
            <p class="page-subtitle">{{ $logs->total() }} recorded actions</p>
        </div>
    </div>

    {{-- ── Audit log table ── --}}
    <div class="table-card">
        @if($logs->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">📋</div>
                <h3>No audit log entries yet</h3>
                <p>Admin actions will appear here as they happen.</p>
            </div>
        @else
            @php
                $actionLabels = [
                    'ticket.approved'   => 'Approved Ticket',
                    'ticket.overridden' => 'Overridden Ticket',
                    'ticket.resolved'   => 'Resolved Ticket',
                    'ticket.sla_updated' => 'SLA Deadline Updated',
                    'tickets.exported'   => 'Exported Tickets (CSV)',
                    'staff.created'     => 'Created Staff',
                    'staff.deleted'     => 'Deleted Staff',
                    'staff.updated'     => 'Updated Staff',
                    'staff.password_reset'  => 'Staff Password Reset',
                    'ticket.walkin_created' => 'Walk-in Ticket Created',
                    'user.updated'          => 'Villager Updated',
                    'user.password_reset'   => 'Villager Password Reset',
                    'user.deleted'          => 'Villager Deleted',
                    'knowledge.synced'  => 'Synced Knowledge Base',
                    'ml.retrain_started' => 'Started ML Retraining',
                    'ml.retrain_auto'    => 'Auto ML Retraining',
                ];
            @endphp
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Target</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td data-label="Time">{{ $log->created_at->format('d M Y, H:i') }}</td>
                            <td data-label="Admin" style="font-weight:600">{{ $log->user->name ?? '—' }}</td>
                            <td data-label="Action">{{ $actionLabels[$log->action] ?? $log->action }}</td>
                            <td data-label="Target">
                                {{ $log->target_type ?? '—' }}{{ $log->target_id ? ' #' . $log->target_id : '' }}
                            </td>
                            <td data-label="IP Address" style="color:var(--text-secondary)">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- ── Pagination ── --}}
    @if($logs->hasPages())
        <div class="pagination-bar">
            @if($logs->onFirstPage())
                <span class="page-link disabled">‹ Prev</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}" class="page-link">‹ Prev</a>
            @endif

            <span class="page-link dots">Halaman {{ $logs->currentPage() }} daripada {{ $logs->lastPage() }}</span>

            @if($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}" class="page-link">Next ›</a>
            @else
                <span class="page-link disabled">Next ›</span>
            @endif
        </div>
    @endif

    </div>
    </main>
</div>
</body>
</html>
