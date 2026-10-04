<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Edit Staff — {{ $user->name }} — Admin Desa Punggul</title>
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
        <h1>Edit Staff — {{ $user->name }}</h1>
    </div>

    @if (session('success'))
        <div class="alert alert-success" style="max-width: 560px;">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="detail-card" style="max-width: 560px;">
        <div class="alert alert-info">
            <span>ℹ️</span>
            <span>Changing the department immediately changes which tickets this staff member can see.</span>
        </div>

        {{-- Shown when the department differs from the saved one (live via JS,
             or after a failed submit that kept the changed value) --}}
        <div class="alert alert-warning" id="dept-warning"
             @if(old('department', $user->department) === $user->department) hidden @endif>
            <span>⚠️</span>
            <span>
                Moving {{ $user->name }} out of <strong>{{ $user->department }}</strong>:
                they will lose access to that department's tickets — including any they are
                working on — and see the new department's tickets instead.
            </span>
        </div>

        <form method="POST" action="{{ route('admin.staff.update', $user) }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="name">Full Name</label>
                <input type="text" id="name" name="name"
                       class="form-input {{ $errors->has('name') ? 'has-error' : '' }}"
                       value="{{ old('name', $user->name) }}" required>
                @error('name') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <div class="field-hint">This is the login credential — tell them if you change it.</div>
                <input type="tel" id="phone" name="phone"
                       class="form-input {{ $errors->has('phone') ? 'has-error' : '' }}"
                       placeholder="08xxxxxxxxxx" value="{{ old('phone', $user->phone) }}" required>
                @error('phone') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <div class="field-hint">Optional.</div>
                <input type="email" id="email" name="email"
                       class="form-input {{ $errors->has('email') ? 'has-error' : '' }}"
                       value="{{ old('email', $user->email) }}">
                @error('email') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="department">Department</label>
                <select name="department" id="department"
                        data-original="{{ $user->department }}"
                        class="form-select {{ $errors->has('department') ? 'has-error' : '' }}" required>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ old('department', $user->department) === $dept ? 'selected' : '' }}>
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
                    <option value="pic" {{ old('role', $user->role) === 'pic' ? 'selected' : '' }}>PIC Staff</option>
                    <option value="kepala_desa" {{ old('role', $user->role) === 'kepala_desa' ? 'selected' : '' }}>Kepala Desa</option>
                </select>
                <p class="field-hint" style="margin-top:8px;margin-bottom:0">
                    Kepala Desa receives all Darurat escalations and must be in the Kepala Desa department.
                    PIC Staff see tickets from their department.
                </p>
                @error('role') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">New Password</label>
                <div class="field-hint">Optional. Changing it signs them out of all devices.</div>
                <input type="password" id="password" name="password"
                       class="form-input {{ $errors->has('password') ? 'has-error' : '' }}"
                       placeholder="Leave blank to keep current password"
                       autocomplete="new-password">
                @error('password') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group" id="password-confirm-group" hidden>
                <label class="form-label" for="password_confirmation">Confirm New Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-input" autocomplete="new-password">
            </div>

            <div style="display:flex; align-items:center; gap:14px; margin-top:24px;">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="{{ route('admin.staff.index') }}" style="font-size:13px; font-weight:700; color:var(--text-secondary); text-decoration:none;">Cancel</a>
            </div>
        </form>
    </div>

    {{-- ── Admin password reset (phone-only accounts / forgotten passwords) ── --}}
    <div class="detail-card" style="max-width: 560px; margin-top: 20px;">
        <h2>Reset Password</h2>
        <p class="field-hint">
            Use this to reset the password for phone-only accounts or forgotten passwords.
            They will be signed out of all devices.
        </p>
        <form method="POST" action="{{ route('admin.staff.reset-password', $user) }}"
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

<script>
(function () {
    // Department-change warning
    const dept    = document.getElementById('department');
    const warning = document.getElementById('dept-warning');
    dept.addEventListener('change', () => {
        warning.hidden = dept.value === dept.dataset.original;
    });

    // Kepala Desa role ⇔ Kepala Desa department (also enforced server-side)
    const role = document.getElementById('role');
    role.addEventListener('change', () => {
        if (role.value === 'kepala_desa') {
            dept.value = 'Kepala Desa';
            dept.dispatchEvent(new Event('change'));
        }
    });

    // Confirm field only when a new password is being set
    const password = document.getElementById('password');
    const confirmGroup = document.getElementById('password-confirm-group');
    const confirmInput = document.getElementById('password_confirmation');
    const toggleConfirm = () => {
        const show = password.value.length > 0;
        confirmGroup.hidden = !show;
        confirmInput.required = show;
        if (!show) confirmInput.value = '';
    };
    password.addEventListener('input', toggleConfirm);
    toggleConfirm();
})();
</script>
</body>
</html>
