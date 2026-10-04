<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Edit Villager — {{ $user->name }} — Admin Desa Punggul</title>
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
    <a href="{{ route('admin.users.index') }}" class="back-link">← All Villagers</a>

    <div class="page-header" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
        <h1>Edit Villager — {{ $user->name }}</h1>
        <span class="badge badge-role-villager">Villager</span>
    </div>

    @if (session('success'))
        <div class="alert alert-success" style="max-width: 560px;">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- ── Section 1: Basic info ── --}}
    <div class="detail-card" style="max-width: 560px;">
        <h2>Basic Information</h2>

        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="name">Full Name</label>
                <input type="text" id="name" name="name"
                       class="form-input {{ $errors->has('name') ? 'has-error' : '' }}"
                       value="{{ old('name', $user->name) }}" maxlength="255" required>
                @error('name') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <div class="field-hint">Login credential (phone or email required). Links their tickets in My Reports — existing tickets move to the new number if you change it.</div>
                <input type="tel" id="phone" name="phone"
                       class="form-input {{ $errors->has('phone') ? 'has-error' : '' }}"
                       placeholder="08xxxxxxxxxx" value="{{ old('phone', $user->phone) }}" maxlength="20">
                @error('phone') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <div class="field-hint">Optional if a phone is set. Lets them use Forgot Password.</div>
                <input type="email" id="email" name="email"
                       class="form-input {{ $errors->has('email') ? 'has-error' : '' }}"
                       value="{{ old('email', $user->email) }}" maxlength="255">
                @error('email') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div style="display:flex; align-items:center; gap:14px; margin-top:24px;">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="{{ route('admin.users.index') }}" style="font-size:13px; font-weight:700; color:var(--text-secondary); text-decoration:none;">Cancel</a>
            </div>
        </form>
    </div>

    {{-- ── Section 2: Reset password ── --}}
    <div class="detail-card" style="max-width: 560px; margin-top: 20px;">
        <h2>Reset Password</h2>
        <div class="alert alert-warning">
            <span>⚠️</span>
            <span>This will end all active sessions for this user.</span>
        </div>

        <form method="POST" action="{{ route('admin.users.reset-password', $user) }}"
              onsubmit="return confirm(@js('Reset password for ' . $user->name . '?'))">
            @csrf
            <div class="form-group">
                <label class="form-label" for="reset_password">New Password</label>
                <input type="password" id="reset_password" name="password"
                       class="form-input {{ $errors->resetPassword->has('password') ? 'has-error' : '' }}"
                       minlength="8" autocomplete="new-password" required>
                @error('password', 'resetPassword') <div class="field-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="reset_password_confirmation">Confirm Password</label>
                <input type="password" id="reset_password_confirmation" name="password_confirmation"
                       class="form-input" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-warning">Reset Password</button>
        </form>
    </div>

    </div>
    </main>
</div>
</body>
</html>
