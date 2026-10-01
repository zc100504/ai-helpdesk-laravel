<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>My Tickets — PIC Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

<div class="admin-layout">
    @include('pic.layout')

    <main class="admin-main">
    <div class="admin-content">

    {{-- ── Flash messages ── --}}
    @if (session('success'))
        <div class="alert alert-success">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ── Page header ── --}}
    <div class="page-header">
        <div>
            <h1>My Tickets</h1>
            <p class="page-subtitle">
                {{ auth()->user()->department }}
                — {{ $counts['all'] }} tickets assigned
            </p>
            <div class="pic-rating">
                <span class="star">★</span>
                @if($rating?->total)
                    <strong>{{ $rating->avg }}/5</strong> villager rating ({{ $rating->total }} {{ \Illuminate\Support\Str::plural('rating', $rating->total) }})
                @else
                    No villager ratings yet
                @endif
            </div>
        </div>
    </div>

    @if(auth()->user()->role === 'kepala_desa')
        <div class="alert alert-warning">
            <span>⚠️</span>
            <span>Showing Darurat escalations only — tickets requiring Kepala Desa attention.</span>
        </div>
    @endif

    @if(auth()->user()->department === 'Sekretaris Desa')
        <div class="alert alert-info">
            <span>ℹ️</span>
            <span>Includes Tinggi priority escalations from other departments.</span>
        </div>
    @endif

    {{-- ── Filters ── --}}
    @php
        $baseQuery = request()->except(['status', 'page']);
        $currentStatus = request('status');
    @endphp

    <div class="filter-bar">
        <div class="filter-tabs">
            <a href="{{ route('pic.tickets.index', $baseQuery) }}"
               class="filter-tab {{ !$currentStatus ? 'active' : '' }}">
                All <span class="tab-count">{{ $counts['all'] }}</span>
            </a>
            <a href="{{ route('pic.tickets.index', array_merge($baseQuery, ['status' => 'open'])) }}"
               class="filter-tab {{ $currentStatus === 'open' ? 'active' : '' }}">
                Open <span class="tab-count">{{ $counts['open'] }}</span>
            </a>
            <a href="{{ route('pic.tickets.index', array_merge($baseQuery, ['status' => 'in_progress'])) }}"
               class="filter-tab {{ $currentStatus === 'in_progress' ? 'active' : '' }}">
                In Progress <span class="tab-count">{{ $counts['in_progress'] }}</span>
            </a>
            <a href="{{ route('pic.tickets.index', array_merge($baseQuery, ['status' => 'resolved'])) }}"
               class="filter-tab {{ $currentStatus === 'resolved' ? 'active' : '' }}">
                Resolved <span class="tab-count">{{ $counts['resolved'] }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('pic.tickets.index') }}">
            @if($currentStatus)
                <input type="hidden" name="status" value="{{ $currentStatus }}">
            @endif
            <select name="sla_filter" class="filter-select" onchange="this.form.submit()">
                <option value="">All SLA</option>
                <option value="overdue" {{ request('sla_filter') === 'overdue' ? 'selected' : '' }}>Overdue only</option>
                <option value="at_risk" {{ request('sla_filter') === 'at_risk' ? 'selected' : '' }}>At risk only</option>
            </select>
        </form>
    </div>

    {{-- ── Tickets table ── --}}
    <div class="table-card">
        @if($tickets->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                @if(request('sla_filter'))
                    <h3>No matching tickets</h3>
                    <p>No {{ request('sla_filter') === 'overdue' ? 'overdue' : 'at-risk' }} tickets — nice work.</p>
                @else
                    <h3>No tickets yet</h3>
                    <p>No tickets assigned to your department yet.</p>
                @endif
            </div>
        @else
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Subject</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>SLA</th>
                        <th class="col-submitted">Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $ticket)
                        @php
                            $prediction = $ticket->mlPrediction;
                            $priorityRaw = $prediction?->admin_priority ?? $prediction?->predicted_priority;
                            $priorityLabel = [
                                'darurat' => 'Darurat',
                                'tinggi'  => 'Tinggi',
                                'sedang'  => 'Sedang',
                                'rendah'  => 'Rendah',
                            ][$priorityRaw] ?? null;

                            $statusLabels = [
                                'open'         => 'Open',
                                'in_progress'  => 'In Progress',
                                'resolved'     => 'Resolved',
                                'Ditangguhkan' => 'On Hold',
                            ];
                        @endphp
                        <tr style="animation-delay: {{ min($loop->index, 12) * 0.05 }}s">
                            <td class="ticket-id" data-label="ID">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</td>
                            <td class="ticket-subject" data-label="Subject">
                                {{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}
                                @if($ticket->escalated_to === 'kepala_desa')
                                    <span class="badge badge-danger">Escalated</span>
                                @elseif($ticket->escalated_to === 'sekretaris_desa')
                                    <span class="badge badge-warning">Monitored</span>
                                @endif
                            </td>
                            <td data-label="Priority">
                                @if($priorityRaw)
                                    <span class="badge badge-priority-{{ $priorityRaw }}">
                                        <span class="badge-dot"></span>{{ $priorityLabel }}
                                    </span>
                                @else
                                    <span class="text-muted-cell">—</span>
                                @endif
                            </td>
                            <td data-label="Status">
                                <span class="badge badge-{{ $ticket->status }}">
                                    <span class="badge-dot"></span>{{ $statusLabels[$ticket->status] ?? ucfirst($ticket->status) }}
                                </span>
                            </td>
                            <td data-label="SLA">
                                @include('partials.sla-badge', ['ticket' => $ticket])
                            </td>
                            <td class="ticket-date col-submitted" data-label="Submitted">{{ $ticket->created_at->format('d M Y') }}</td>
                            <td data-label="Action">
                                <a href="{{ route('pic.tickets.show', $ticket) }}" class="btn-review">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- ── Pagination ── --}}
    @if($tickets->hasPages())
        <div class="pagination-bar">
            @if($tickets->onFirstPage())
                <span class="page-link disabled">‹ Prev</span>
            @else
                <a href="{{ $tickets->previousPageUrl() }}" class="page-link">‹ Prev</a>
            @endif

            <span class="page-link dots">Page {{ $tickets->currentPage() }} of {{ $tickets->lastPage() }}</span>

            @if($tickets->hasMorePages())
                <a href="{{ $tickets->nextPageUrl() }}" class="page-link">Next ›</a>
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
