<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Support Tickets — Admin Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

<div class="admin-layout">
    @include('admin.partials.sidebar')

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
    <div class="page-header" style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; flex-wrap:wrap;">
        <div>
            <h1>Support Tickets</h1>
            <p class="page-subtitle">{{ $statusCounts['all'] }} tiket keseluruhan</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="{{ route('admin.tickets.create-walkin') }}" class="btn btn-primary">
            + Create Walk-in Ticket
        </a>
        <form method="POST"
              action="{{ route('admin.sync.drive') }}"
              style="display:inline">
            @csrf
            <button type="submit" class="btn btn-secondary"
                    onclick="return confirm(
                      'Sync knowledge base from Google Drive?'
                    )">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-right:6px;vertical-align:-2px"><use href="#icon-refresh"/></svg>
                Sync Knowledge Base
            </button>
        </form>
        </div>
    </div>

    {{-- ── Analytics Cards ── --}}
    <div class="analytics-grid analytics-grid-6">

        {{-- Total tickets --}}
        <div class="analytics-card">
            <div class="analytics-icon analytics-icon-total">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="8" y1="13" x2="16" y2="13"/>
                    <line x1="8" y1="17" x2="12" y2="17"/>
                </svg>
            </div>
            <div class="analytics-content">
                <div class="analytics-number">{{ $statusCounts['all'] }}</div>
                <div class="analytics-label">Total Tickets</div>
                <div class="analytics-sub">{{ $thisMonthCount }} this month</div>
            </div>
        </div>

        {{-- Pending review --}}
        <div class="analytics-card {{ $statusCounts['open'] > 0 ? 'analytics-card-warning' : '' }}">
            <div class="analytics-icon analytics-icon-pending">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
            </div>
            <div class="analytics-content">
                <div class="analytics-number">{{ $statusCounts['open'] }}</div>
                <div class="analytics-label">Pending Review</div>
                <div class="analytics-sub">{{ $statusCounts['in_progress'] }} in progress</div>
            </div>
        </div>

        {{-- ML agreement rate --}}
        <div class="analytics-card">
            <div class="analytics-icon analytics-icon-ml">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M12 2a10 10 0 100 20 10 10 0 000-20z"/>
                    <path d="M12 6v6l4 2"/>
                </svg>
            </div>
            <div class="analytics-content">
                <div class="analytics-number">
                    @if($mlAgreementRate !== null)
                        {{ $mlAgreementRate }}%
                    @else
                        —
                    @endif
                </div>
                <div class="analytics-label">ML Agreement Rate</div>
                <div class="analytics-sub">Admin approved AI recommendation</div>
            </div>
        </div>

        {{-- Average resolution --}}
        <div class="analytics-card">
            <div class="analytics-icon analytics-icon-resolve">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
            <div class="analytics-content">
                <div class="analytics-number">
                    @if($avgResolutionDays !== null)
                        {{ $avgResolutionDays }}d
                    @else
                        —
                    @endif
                </div>
                <div class="analytics-label">Avg Resolution Time</div>
                <div class="analytics-sub">
                    @if($statusCounts['resolved'] > 0)
                        {{ $statusCounts['resolved'] }} resolved
                    @else
                        No resolved tickets yet
                    @endif
                </div>
            </div>
        </div>

        {{-- SLA compliance --}}
        <div class="analytics-card {{ $slaMetrics['currently_overdue'] > 0 ? 'analytics-card-warning' : '' }}">
            <div class="analytics-icon analytics-icon-pending">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="13" r="8"/>
                    <path d="M12 9v4l2 2M9 2h6M12 2v3"/>
                </svg>
            </div>
            <div class="analytics-content">
                <div class="analytics-number">
                    {{ $slaMetrics['sla_percentage'] !== null ? $slaMetrics['sla_percentage'] . '%' : '—' }}
                </div>
                <div class="analytics-label">Resolved Within SLA</div>
                <div class="analytics-sub">
                    {{ $slaMetrics['currently_overdue'] }} overdue · {{ $slaMetrics['currently_at_risk'] }} at risk
                </div>
            </div>
        </div>

        {{-- Villager satisfaction --}}
        <div class="analytics-card">
            <div class="analytics-icon analytics-icon-pending">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
            </div>
            <div class="analytics-content">
                <div class="analytics-number">
                    @if($ratingData?->total_rated)
                        {{ $ratingData->avg_rating }}<span class="analytics-unit">/5</span>
                    @else
                        —
                    @endif
                </div>
                <div class="analytics-label">Average Satisfaction</div>
                <div class="analytics-sub">
                    @if($ratingData?->total_rated)
                        {{ $ratingData->total_rated }} ratings · {{ $ratingData->satisfied }} satisfied · {{ $ratingData->unsatisfied }} unsatisfied
                    @else
                        No ratings yet
                    @endif
                </div>
            </div>
        </div>

    </div>

    {{-- Priority distribution bar --}}
    @if(array_sum($priorityDist) > 0)
        <div class="priority-dist-card">
            <div class="priority-dist-header">
                <span class="priority-dist-title">Priority Distribution</span>
                @if($topCategory)
                    <span class="priority-dist-sub">Top category: <strong>{{ $topCategory->category }}</strong></span>
                @endif
            </div>
            <div class="priority-dist-bars">
                @php
                    $total = array_sum($priorityDist);
                    $priorityConfig = [
                        'darurat' => ['label' => 'Darurat', 'color' => 'var(--danger)'],
                        'tinggi'  => ['label' => 'Tinggi',  'color' => 'var(--warning)'],
                        'sedang'  => ['label' => 'Sedang',  'color' => 'var(--info)'],
                        'rendah'  => ['label' => 'Rendah',  'color' => 'var(--text-muted)'],
                    ];
                @endphp
                @foreach($priorityConfig as $key => $config)
                    @php $count = $priorityDist[$key] ?? 0; @endphp
                    @if($count > 0)
                        <div class="dist-row">
                            <span class="dist-label">{{ $config['label'] }}</span>
                            <div class="dist-bar-track">
                                <div class="dist-bar-fill" style="width: {{ round(($count / $total) * 100) }}%; background: {{ $config['color'] }}"></div>
                            </div>
                            <span class="dist-count">
                                {{ $count }}
                                <span class="dist-pct">({{ round(($count / $total) * 100) }}%)</span>
                            </span>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── Filters ── --}}
    @php
        // Preserve the other filter param when switching tabs / dropdown.
        $baseQuery = request()->except(['status', 'page']);
        $currentStatus = request('status');
    @endphp

    <div class="filter-bar">
        <div class="filter-tabs">
            <a href="{{ route('admin.tickets.index', $baseQuery) }}"
               class="filter-tab {{ !$currentStatus ? 'active' : '' }}">
                All <span class="tab-count">{{ $statusCounts['all'] }}</span>
            </a>
            <a href="{{ route('admin.tickets.index', array_merge($baseQuery, ['status' => 'open'])) }}"
               class="filter-tab {{ $currentStatus === 'open' ? 'active' : '' }}">
                Open <span class="tab-count">{{ $statusCounts['open'] }}</span>
            </a>
            <a href="{{ route('admin.tickets.index', array_merge($baseQuery, ['status' => 'in_progress'])) }}"
               class="filter-tab {{ $currentStatus === 'in_progress' ? 'active' : '' }}">
                In Progress <span class="tab-count">{{ $statusCounts['in_progress'] }}</span>
            </a>
            <a href="{{ route('admin.tickets.index', array_merge($baseQuery, ['status' => 'resolved'])) }}"
               class="filter-tab {{ $currentStatus === 'resolved' ? 'active' : '' }}">
                Resolved <span class="tab-count">{{ $statusCounts['resolved'] }}</span>
            </a>
        </div>

        <a href="{{ route('admin.tickets.export', array_filter($filters)) }}"
           class="btn btn-secondary export-btn">
            ⬇ Export CSV
        </a>
    </div>

    {{-- Search + filters; the status tab above is carried as a hidden field --}}
    <form method="GET" action="{{ route('admin.tickets.index') }}" class="queue-filters" role="search">
        @if($currentStatus)
            <input type="hidden" name="status" value="{{ $currentStatus }}">
        @endif

        <div class="queue-search">
            <input type="search" name="search" class="filter-select user-search-input queue-search-input"
                   value="{{ $filters['search'] }}"
                   placeholder="Search ID, name, phone, email, subject…"
                   aria-label="Search tickets">
            <button type="submit" class="btn btn-primary user-search-btn">Search</button>
        </div>

        <div class="queue-filter-row">
            <select name="priority" class="filter-select" onchange="this.form.submit()" aria-label="Priority">
                <option value="">All Priorities</option>
                <option value="darurat" {{ $filters['priority'] === 'darurat' ? 'selected' : '' }}>Emergency (Darurat)</option>
                <option value="tinggi"  {{ $filters['priority'] === 'tinggi'  ? 'selected' : '' }}>High (Tinggi)</option>
                <option value="sedang"  {{ $filters['priority'] === 'sedang'  ? 'selected' : '' }}>Medium (Sedang)</option>
                <option value="rendah"  {{ $filters['priority'] === 'rendah'  ? 'selected' : '' }}>Low (Rendah)</option>
            </select>

            <select name="category" class="filter-select" onchange="this.form.submit()" aria-label="Category">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ $filters['category'] === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>

            <select name="sla" class="filter-select" onchange="this.form.submit()" aria-label="SLA status">
                <option value="">All SLA</option>
                <option value="overdue"  {{ $filters['sla'] === 'overdue'  ? 'selected' : '' }}>Overdue</option>
                <option value="at_risk"  {{ $filters['sla'] === 'at_risk'  ? 'selected' : '' }}>At Risk</option>
                <option value="on_track" {{ $filters['sla'] === 'on_track' ? 'selected' : '' }}>On Track</option>
            </select>

            <label class="queue-date">
                <span>From</span>
                <input type="date" name="date_from" class="filter-select" value="{{ $filters['date_from'] }}"
                       max="{{ $filters['date_to'] ?: '' }}" onchange="this.form.submit()">
            </label>
            <label class="queue-date">
                <span>To</span>
                <input type="date" name="date_to" class="filter-select" value="{{ $filters['date_to'] }}"
                       min="{{ $filters['date_from'] ?: '' }}" onchange="this.form.submit()">
            </label>
        </div>
    </form>

    @php $activeFilters = array_filter(\Illuminate\Support\Arr::except($filters, 'status')); @endphp
    @if($activeFilters)
        <div class="filter-summary">
            <span>
                {{ $tickets->total() }} matching {{ \Illuminate\Support\Str::plural('ticket', $tickets->total()) }}
                @if($filters['search']) · “{{ $filters['search'] }}”@endif
                @if($filters['priority']) · Priority: {{ ucfirst($filters['priority']) }}@endif
                @if($filters['category']) · {{ $filters['category'] }}@endif
                @if($filters['sla']) · SLA: {{ str_replace('_', ' ', $filters['sla']) }}@endif
                @if($filters['date_from'] || $filters['date_to'])
                    · {{ $filters['date_from'] ?: '…' }} → {{ $filters['date_to'] ?: '…' }}
                @endif
            </span>
            <a href="{{ route('admin.tickets.index', array_filter(['status' => $currentStatus])) }}">Clear filters</a>
        </div>
    @endif

    {{-- ── Tickets table ── --}}
    <div class="table-card">
        @if($tickets->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                @if(array_filter($filters))
                    <h3>No matching tickets</h3>
                    <p>Try a different search or <a href="{{ route('admin.tickets.index') }}">clear all filters</a>.</p>
                @else
                    <h3>No tickets yet</h3>
                    <p>Tiket aduan akan dipaparkan di sini apabila ada.</p>
                @endif
            </div>
        @else
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Subject</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>ML Status</th>
                        <th>SLA</th>
                        <th class="col-submitted">Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $ticket)
                        @php
                            $prediction = $ticket->mlPrediction;

                            $priorityRaw = $prediction?->admin_priority
                                           ?? $prediction?->predicted_priority;
                            $priorityLabel = [
                                'darurat' => 'Darurat',
                                'tinggi'  => 'Tinggi',
                                'sedang'  => 'Sedang',
                                'rendah'  => 'Rendah',
                            ][$priorityRaw] ?? null;
                            $priorityKey = $priorityRaw;

                            $mlStatus = $prediction->status ?? 'pending';
                            $mlStatusLabel = ['pending' => 'Pending', 'approved' => 'Approved', 'overridden' => 'Overridden'][$mlStatus] ?? ucfirst($mlStatus);
                        @endphp
                        <tr style="animation-delay: {{ min($loop->index, 12) * 0.05 }}s">
                            <td class="ticket-id" data-label="ID">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</td>
                            <td class="ticket-subject" data-label="Subject">{{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}</td>
                            @php $category = $prediction?->admin_category ?? $prediction?->predicted_category; @endphp
                            <td class="{{ $category ? '' : 'text-muted-cell' }}" data-label="Category">
                                {{ $category ?? 'Pending' }}
                            </td>
                            <td data-label="Priority">
                                @if($priorityKey)
                                    <span class="badge badge-priority-{{ $priorityKey }}">
                                        <span class="badge-dot"></span>{{ $priorityLabel }}
                                    </span>
                                @else
                                    <span class="text-muted-cell">—</span>
                                @endif
                            </td>
                            <td data-label="ML Status">
                                <span class="badge badge-ml-{{ $mlStatus }}">
                                    <span class="badge-dot"></span>{{ $mlStatusLabel }}
                                </span>
                            </td>
                            <td data-label="SLA">
                                @include('partials.sla-badge', ['ticket' => $ticket])
                            </td>
                            <td class="ticket-date col-submitted" data-label="Submitted">{{ $ticket->created_at->format('d M Y') }}</td>
                            <td data-label="Action">
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn-review">Review</a>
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

            <span class="page-link dots">Halaman {{ $tickets->currentPage() }} daripada {{ $tickets->lastPage() }}</span>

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
