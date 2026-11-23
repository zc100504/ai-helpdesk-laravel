{{--
    Peran + Bagian for the staff create/edit forms (UAT OBS-8, 2026-11-23).
    Role first. Kepala Desa ⇔ department "Kepala Desa", so choosing the
    Kepala Desa role shows the department as fixed text (the select is
    disabled and StaffController::validateStaff fills it in); Staf PIC
    picks from the other departments only. Works without JS too: the
    server sets the department for a Kepala Desa whatever was sent.
    Needs: $departments; $user on the edit page (absent on create).
--}}
@php
    $currentUser   = $user ?? null;
    $isKepala      = old('role', $currentUser?->role ?? 'pic') === 'kepala_desa';
    $selectedDept  = old('department', $currentUser?->department);
    $picDepartments = array_values(array_filter(
        $departments,
        fn ($d) => $d !== \App\Http\Controllers\Admin\StaffController::KEPALA_DEPARTMENT
    ));
@endphp
<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label class="bd-label" for="role">Peran</label>
        <select name="role" id="role" required class="bd-input @error('role') is-invalid @enderror">
            <option value="pic" @selected(! $isKepala)>Staf PIC</option>
            <option value="kepala_desa" @selected($isKepala)>Kepala Desa</option>
        </select>
        @error('role') <p class="bd-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="bd-label" for="department">Bagian</label>
        <div id="dept-pic" @if ($isKepala) hidden @endif>
            <select name="department" id="department" @if ($currentUser) data-original="{{ $currentUser->department }}" @endif
                    @if ($isKepala) disabled @else required @endif
                    class="bd-input @error('department') is-invalid @enderror">
                <option value="">Pilih bagian...</option>
                @foreach ($picDepartments as $dept)
                    <option value="{{ $dept }}" @selected($selectedDept === $dept)>{{ $dept }}</option>
                @endforeach
            </select>
        </div>
        {{-- flex + items-center: a <p> doesn't centre its text in the h-10 box
             like a select does (UAT run 3, B1). [hidden] still wins: Tailwind
             v4's preflight makes it display:none !important --}}
        <p id="dept-kepala" class="bd-input flex items-center gap-1 bg-sage text-muted" @unless ($isKepala) hidden @endunless>
            Kepala Desa <span class="text-faint">(otomatis)</span>
        </p>
        @error('department') <p class="bd-error">{{ $message }}</p> @enderror
    </div>
</div>
<p class="bd-hint -mt-2">Kepala Desa menerima semua laporan Darurat; bagiannya otomatis Kepala Desa. Staf PIC melihat laporan untuk bagiannya.</p>
<script>
(function () {
    const role   = document.getElementById('role');
    const dept   = document.getElementById('department');
    const picBox = document.getElementById('dept-pic');
    const kepala = document.getElementById('dept-kepala');
    role.addEventListener('change', () => {
        const isKepala = role.value === 'kepala_desa';
        picBox.hidden = isKepala;
        kepala.hidden = !isKepala;
        dept.disabled = isKepala;
        dept.required = !isKepala;
        // Lets the edit page re-check its "moving department" warning
        dept.dispatchEvent(new Event('change'));
    });
})();
</script>
