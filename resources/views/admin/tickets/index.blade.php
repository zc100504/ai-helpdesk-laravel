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

        <form method="GET" action="{{ route('admin.tickets.index') }}">
            @if($currentStatus)
                <input type="hidden" name="status" value="{{ $currentStatus }}">
            @endif
            <select name="priority" class="filter-select" onchange="this.form.submit()">
                <option value="">All Priorities</option>
                <option value="darurat" {{ request('priority') === 'darurat' ? 'selected' : '' }}>Emergency (Darurat)</option>
                <option value="tinggi"  {{ request('priority') === 'tinggi'  ? 'selected' : '' }}>High (Tinggi)</option>
                <option value="sedang"  {{ request('priority') === 'sedang'  ? 'selected' : '' }}>Medium (Sedang)</option>
                <option value="rendah"  {{ request('priority') === 'rendah'  ? 'selected' : '' }}>Low (Rendah)</option>
            </select>
        </form>
    </div>

    {{-- ── Tickets table ── --}}
    <div class="table-card">
        @if($tickets->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>No tickets yet</h3>
                <p>Tiket aduan akan dipaparkan di sini apabila ada.</p>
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
                            <td class="{{ $prediction?->predicted_category ? '' : 'text-muted-cell' }}" data-label="Category">
                                {{ $prediction?->predicted_category ?? 'Pending' }}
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
