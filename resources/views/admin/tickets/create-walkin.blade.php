<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>Create Walk-in Ticket — Admin Desa Punggul</title>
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
    <a href="{{ route('admin.tickets.index') }}" class="back-link">← Support Tickets</a>

    <div class="page-header">
        <h1>Create Walk-in Ticket</h1>
        <p class="page-subtitle">For villagers visiting the office in person</p>
    </div>

    <div class="detail-card" style="max-width: 640px;">
        <div class="alert alert-info">
            <span>ℹ️</span>
            <span>ML triage will run automatically. You can override the priority if needed.</span>
        </div>

        <form method="POST" action="{{ route('admin.tickets.store-walkin') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="villager_name">Villager Name</label>
                <input type="text" id="villager_name" name="villager_name"
                       class="form-input {{ $errors->has('villager_name') ? 'has-error' : '' }}"
                       value="{{ old('villager_name') }}" maxlength="255" required>
                @error('villager_name') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="villager_phone">Phone Number</label>
                <div class="field-hint">Optional. Enter it exactly as the villager registered (e.g. 08xxxxxxxxxx) so the ticket appears in their My Reports.</div>
                <input type="tel" id="villager_phone" name="villager_phone"
                       class="form-input {{ $errors->has('villager_phone') ? 'has-error' : '' }}"
                       placeholder="08xxxxxxxxxx" value="{{ old('villager_phone') }}" maxlength="20">
                @error('villager_phone') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="subject">Subject</label>
                <input type="text" id="subject" name="subject"
                       class="form-input {{ $errors->has('subject') ? 'has-error' : '' }}"
                       value="{{ old('subject') }}" maxlength="255" required>
                @error('subject') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <div class="field-hint">Write in Indonesian where possible — the ML model is trained on Indonesian text.</div>
                <textarea id="description" name="description" rows="6"
                          class="form-input {{ $errors->has('description') ? 'has-error' : '' }}"
                          minlength="10" required>{{ old('description') }}</textarea>
                @error('description') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="priority_override">Priority Override</label>
                <select id="priority_override" name="priority_override"
                        class="form-select {{ $errors->has('priority_override') ? 'has-error' : '' }}">
                    <option value="">-- Let ML decide (default) --</option>
                    @foreach(['darurat' => 'Darurat', 'tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('priority_override') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('priority_override') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div style="display:flex; align-items:center; gap:14px; margin-top:24px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary" id="walkin-submit">Create Ticket + Run ML Triage</button>
                <a href="{{ route('admin.tickets.index') }}" style="font-size:13px; font-weight:700; color:var(--text-secondary); text-decoration:none;">Cancel</a>
            </div>
        </form>
    </div>

    </div>
    </main>
</div>

<script>
// ML triage can take a few seconds — prevent a double submit creating two tickets
document.querySelector('form').addEventListener('submit', function () {
    const btn = document.getElementById('walkin-submit');
    btn.disabled = true;
    btn.textContent = 'Creating ticket + running ML triage…';
});
</script>
</body>
</html>
