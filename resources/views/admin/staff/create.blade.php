<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Add Staff Account — Admin Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

<div class="admin-layout">
    @include('admin.partials.sidebar')

    <main class="admin-main">
    <div class="admin-content">

    {{-- ── Back button ── --}}
    <a href="{{ route('admin.staff.index') }}" class="back-link">← Staff Management</a>

    <div class="page-header">
        <h1>Add Staff Account</h1>
    </div>

    <div class="detail-card" style="max-width: 560px;">
        <form method="POST" action="{{ route('admin.staff.store') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">Full Name</label>
                <input type="text" id="name" name="name"
                       class="form-input {{ $errors->has('name') ? 'has-error' : '' }}"
                       value="{{ old('name') }}" required>
                @error('name') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <div class="field-hint">This will be the login credential.</div>
                <input type="tel" id="phone" name="phone"
                       class="form-input {{ $errors->has('phone') ? 'has-error' : '' }}"
                       placeholder="08xxxxxxxxxx" value="{{ old('phone') }}" required>
                @error('phone') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <div class="field-hint">Optional.</div>
                <input type="email" id="email" name="email"
                       class="form-input {{ $errors->has('email') ? 'has-error' : '' }}"
                       value="{{ old('email') }}">
                @error('email') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="department">Department</label>
                <select name="department" id="department"
                        class="form-select {{ $errors->has('department') ? 'has-error' : '' }}" required>
                    <option value="">Select department...</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ old('department') === $dept ? 'selected' : '' }}>
                            {{ $dept }}
                        </option>
                    @endforeach
                </select>
                @error('department') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="role">Role</label>
                <select name="role" id="role"
                        class="form-select {{ $errors->has('role') ? 'has-error' : '' }}" required>
                    <option value="pic" {{ old('role') === 'pic' ? 'selected' : '' }}>PIC Staff</option>
                    <option value="kepala_desa" {{ old('role') === 'kepala_desa' ? 'selected' : '' }}>Kepala Desa</option>
                </select>
                <p class="field-hint" style="margin-top:8px;margin-bottom:0">
                    Kepala Desa receives all Darurat escalations.
                    PIC Staff see tickets from their department.
                </p>
                @error('role') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password"
                       class="form-input {{ $errors->has('password') ? 'has-error' : '' }}"
                       autocomplete="new-password" required>
                @error('password') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-input" autocomplete="new-password" required>
            </div>

            <div style="display:flex; align-items:center; gap:14px; margin-top:24px;">
                <button type="submit" class="btn btn-primary">Create Account</button>
                <a href="{{ route('admin.staff.index') }}" style="font-size:13px; font-weight:700; color:var(--text-secondary); text-decoration:none;">Cancel</a>
            </div>
        </form>
    </div>

    </div>
    </main>
</div>
</body>
</html>
