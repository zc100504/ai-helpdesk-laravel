<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Staff Management — Admin Desa Punggul</title>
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
    @if (session('info'))
        <div class="alert alert-info">
            <span>ℹ️</span>
            <span>{{ session('info') }}</span>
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
            <h1>Staff Management</h1>
            <p class="page-subtitle">{{ $staff->count() }} staff accounts</p>
        </div>
        <a href="{{ route('admin.staff.create') }}" class="btn btn-primary">
            + Add Staff
        </a>
    </div>

    {{-- ── Staff table (grouped by department) ── --}}
    <div class="table-card">
        @if($staff->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">👥</div>
                <h3>No staff accounts yet</h3>
                <p>Add your first staff member.</p>
            </div>
        @else
            @php
                $deptOrder = [
                    'Kepala Desa',
                    'Sekretaris Desa',
                    'Kasi Pelayanan',
                    'Kasi Pemerintahan',
                    'Kasi Kesejahteraan',
                ];
                $grouped = $staff->groupBy('department');
            @endphp
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deptOrder as $dept)
                        @continue(!$grouped->has($dept))
                        <tr class="staff-dept-header">
                            <td colspan="5">{{ $dept }}</td>
                        </tr>
                        @foreach($grouped[$dept] as $member)
                            <tr>
                                <td data-label="Name" style="font-weight:600">{{ $member->name }}</td>
                                <td data-label="Role">
                                    @if($member->role === 'kepala_desa')
                                        <span class="badge badge-role-kepala_desa">Kepala Desa</span>
                                    @else
                                        <span class="badge badge-role-pic">PIC Staff</span>
                                    @endif
                                </td>
                                <td data-label="Phone" class="staff-phone">{{ $member->phone }}</td>
                                <td data-label="Email" style="color:var(--text-secondary)">{{ $member->email ?? '—' }}</td>
                                <td data-label="Action">
                                    @if($member->id !== auth()->id())
                                        <div class="staff-actions">
                                            <a href="{{ route('admin.staff.edit', $member) }}" class="btn-review">Edit</a>
                                            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}"
                                                  onsubmit="return confirm(@js('Remove ' . $member->name . '? This cannot be undone.'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger-sm">Remove</button>
                                            </form>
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

    </div>
    </main>
</div>
</body>
</html>
