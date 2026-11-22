{{--
    Only one active Kepala Desa (UAT OBS-3). Shown when another account is
    already Kepala Desa; visible only while the role select says Kepala Desa
    (inline script below; the server checks it either way —
    StaffController::checkOneKepalaDesa).
    Needs: $currentKepala (User|null), the #role select on the page.
--}}
@if ($currentKepala)
    <div id="kepala-handover" class="bd-alert bd-alert-warning space-y-2" @if (old('role', $user->role ?? null) !== 'kepala_desa') hidden @endif>
        <p>Kepala Desa yang aktif sekarang: <strong>{{ $currentKepala->name }}</strong>. Hanya boleh ada satu Kepala Desa aktif.</p>
        <label class="flex items-start gap-2.5">
            <input type="checkbox" name="replace_kepala" value="1" class="mt-0.5 size-4 accent-[#1A4731]" @checked(old('replace_kepala'))>
            <span>Gantikan {{ $currentKepala->name }} — akun lama dinonaktifkan dan dikeluarkan (riwayatnya tetap tersimpan).</span>
        </label>
    </div>
    <script>
    (function () {
        const role = document.getElementById('role');
        const box  = document.getElementById('kepala-handover');
        role.addEventListener('change', () => { box.hidden = role.value !== 'kepala_desa'; });
    })();
    </script>
@endif
