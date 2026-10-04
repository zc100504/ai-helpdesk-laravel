<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Manage Villagers — Admin Desa Punggul</title>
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
    <div class="page-header">
        <h1>Manage Villagers</h1>
        <p class="page-subtitle">Registered villager accounts. For staff accounts use Manage Staff.</p>
    </div>

    <div class="alert alert-info">
        <span>ℹ️</span>
        <span>
            Looking for staff accounts?
            <a href="{{ route('admin.staff.index') }}">Go to Manage Staff →</a>
        </span>
    </div>

    {{-- ── Search ── --}}
    <div class="filter-bar">
        <span class="field-hint" style="margin:0">{{ $users->total() }} {{ $search !== '' ? 'matching' : '' }} villager account(s)</span>
        <form method="GET" action="{{ route('admin.users.index') }}" class="user-search" role="search">
            <input type="search" name="search" class="filter-select user-search-input"
                   value="{{ $search }}" placeholder="Search name, phone or email"
                   aria-label="Search villagers">
            <button type="submit" class="btn btn-primary user-search-btn">Search</button>
        </form>
    </div>

    {{-- ── Users table ── --}}
    <div class="table-card">
        @if($users->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">👥</div>
                <h3>No users found</h3>
                <p>
                    @if($search !== '')
                        Nothing matches “{{ $search }}”. <a href="{{ route('admin.users.index') }}">Clear search</a>
                    @else
                        No villager accounts registered yet.
                    @endif
                </p>
            </div>
        @else
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $member)
                        <tr>
                            <td data-label="Name" style="font-weight:600">
                                {{ $member->name }}
                            </td>
                            <td data-label="Phone" class="staff-phone">{{ $member->phone ?? '—' }}</td>
                            <td data-label="Email" style="color:var(--text-secondary)">{{ $member->email ?? '—' }}</td>
                            <td data-label="Action">
                                <div class="staff-actions">
                                    <a href="{{ route('admin.users.edit', $member) }}" class="btn-review">Edit</a>
                                    <form method="POST" action="{{ route('admin.users.destroy', $member) }}"
                                          onsubmit="return confirm(@js('Delete ' . $member->name . '? This cannot be undone.'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- ── Pagination ── --}}
    @if($users->hasPages())
        <div class="pagination-bar">
            @if($users->onFirstPage())
                <span class="page-link disabled">‹ Prev</span>
            @else
                <a href="{{ $users->previousPageUrl() }}" class="page-link">‹ Prev</a>
            @endif

            <span class="page-link dots">Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>

            @if($users->hasMorePages())
                <a href="{{ $users->nextPageUrl() }}" class="page-link">Next ›</a>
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
