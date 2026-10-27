@extends('layouts.staff', ['width' => 'max-w-2xl', 'back' => [route('admin.tickets.index'), 'Laporan Masuk']])

@section('title', 'Buat Laporan Langsung')

@section('content')
<div class="mb-6">
    <h1 class="bd-h1">{{ $lang === 'en' ? 'Create Walk-in Ticket' : 'Buat Laporan Langsung' }}</h1>
    <p class="bd-subtitle">Untuk warga yang datang langsung ke kantor desa</p>
</div>

<form method="POST" action="{{ route('admin.tickets.store-walkin') }}" class="space-y-5">
    @csrf

    <div class="bd-alert bd-alert-info">
        <svg class="mt-0.5 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
        <span>Kategori dan prioritas akan diisi otomatis oleh AI. Anda bisa menentukan prioritas sendiri jika perlu.</span>
    </div>

    <section class="bd-card space-y-5">
        <h2 class="bd-card-title">Data warga</h2>
        <div>
            <label class="bd-label" for="villager_name">Nama Warga</label>
            <input type="text" id="villager_name" name="villager_name" maxlength="255" required
                   class="bd-input @error('villager_name') is-invalid @enderror" value="{{ old('villager_name') }}">
            @error('villager_name') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="bd-label" for="villager_phone">No. HP</label>
            <p class="bd-hint">Opsional. Dipakai staf untuk menghubungi warga. Jika cocok dengan akun warga, laporan bisa ditautkan agar muncul di Laporan Saya miliknya.</p>
            <input type="tel" id="villager_phone" name="villager_phone" maxlength="20" placeholder="08xxxxxxxxxx"
                   class="bd-input @error('villager_phone') is-invalid @enderror" value="{{ old('villager_phone') }}">
            @error('villager_phone') <p class="bd-error">{{ $message }}</p> @enderror

            {{-- Account lookup (script below): admin confirms it's the person at the counter --}}
            <div id="account-match" class="mt-3 rounded-xl border border-[#1A4731]/15 dark:border-[#8FD3AC]/20 bg-sage px-4 py-3" hidden>
                <label class="flex cursor-pointer items-center gap-2.5 text-[13px] text-brand">
                    {{-- disabled (= not sent) until the lookup has shown a name --}}
                    <input type="checkbox" id="link_account" name="link_account" value="1" disabled @checked(old('link_account', '1'))
                           class="size-4 accent-[#1A4731]">
                    <span>Tautkan ke akun <strong id="account-name"></strong> (pastikan orangnya sama)</span>
                </label>
            </div>
            <p id="account-none" class="bd-hint mt-3 !mb-0" hidden>
                Belum ada akun warga dengan nomor ini — laporan disimpan tanpa akun. Laporan akan pindah ke akunnya jika ia mendaftar dengan nomor ini nanti.
            </p>
        </div>
    </section>

    <section class="bd-card space-y-5">
        <h2 class="bd-card-title">Laporan</h2>
        <div>
            <label class="bd-label" for="subject">Judul</label>
            <input type="text" id="subject" name="subject" maxlength="255" required
                   class="bd-input @error('subject') is-invalid @enderror" value="{{ old('subject') }}">
            @error('subject') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="bd-label" for="description">Uraian</label>
            <p class="bd-hint">Tulis dalam Bahasa Indonesia jika bisa — AI dilatih dengan teks Bahasa Indonesia.</p>
            <textarea id="description" name="description" rows="6" minlength="10" required
                      class="bd-input @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
            @error('description') <p class="bd-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="bd-label" for="priority_override">Prioritas</label>
            <select id="priority_override" name="priority_override" class="bd-input @error('priority_override') is-invalid @enderror">
                <option value="">Biarkan AI menentukan (bawaan)</option>
                @foreach (['darurat' => 'Darurat', 'tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('priority_override') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('priority_override') <p class="bd-error">{{ $message }}</p> @enderror
        </div>
    </section>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" id="walkin-submit" class="bd-btn bd-btn-primary">Buat Laporan</button>
        <a href="{{ route('admin.tickets.index') }}" class="bd-btn bd-btn-ghost">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
// AI triage can take a few seconds — prevent a double submit creating two tickets
document.querySelector('form[action="{{ route('admin.tickets.store-walkin') }}"]').addEventListener('submit', function () {
    const btn = document.getElementById('walkin-submit');
    btn.disabled = true;
    btn.textContent = 'Membuat laporan…';
});

// Villager account lookup by phone (debounced). store() re-checks the
// account itself — this only shows the admin who they'd be linking to.
(function () {
    const phone = document.getElementById('villager_phone');
    const match = document.getElementById('account-match');
    const none  = document.getElementById('account-none');
    const box   = document.getElementById('link_account');
    const url   = @json(route('admin.villagers.lookup'));
    let timer, seq = 0;

    function reset() { match.hidden = none.hidden = true; box.disabled = true; }

    function check() {
        const value = phone.value.trim();
        const mine  = ++seq;
        if (value.length < 8) { reset(); return; }

        fetch(url + '?phone=' + encodeURIComponent(value), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                if (mine !== seq) return; // a newer keystroke already asked
                document.getElementById('account-name').textContent = data.name || '';
                match.hidden = !data.found;
                none.hidden  = !!data.found;
                box.disabled = !data.found;
            })
            .catch(reset);
    }

    // Any edit hides the old match at once, so a stale name is never linked
    phone.addEventListener('input', () => { reset(); clearTimeout(timer); timer = setTimeout(check, 400); });
    check(); // old() value after a validation error
})();
</script>
@endpush
