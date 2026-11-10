@extends('layouts.staff')

@section('title', 'Pengaturan AI')

@section('content')
@php
    $en = $lang === 'en';
    $tickets    = $mlStatus['labelled_tickets'] ?? [];
    $approved   = $tickets['approved'] ?? 0;
    $overridden = $tickets['overridden'] ?? 0;
    $total      = $tickets['total'] ?? ($approved + $overridden);
    $required   = $mlStatus['min_tickets_required'] ?? 50;
    $weight     = $mlStatus['real_data_weight'] ?? 3;
    $progress   = $required > 0 ? min(100, round($total / $required * 100)) : 100;
    $ready      = $total >= $required;
    $running    = ($mlStatus['status'] ?? null) === 'running';
    $history    = $mlStatus['retrain_history'] ?? [];

    $models = [
        'category' => ['label' => 'Penentu kategori',  'icon' => 'tag', 'good' => 0.75, 'desc' => 'IndoBERT · 9 kategori'],
        'priority' => ['label' => 'Penentu prioritas', 'icon' => 'gauge', 'good' => 0.70, 'desc' => 'IndoBERT · 4 tingkat'],
        'pic'      => ['label' => 'Penentu bagian',    'icon' => 'users', 'good' => 0.75, 'desc' => 'IndoBERT + LinearSVC · 4 bagian'],
    ];
    $pct = fn ($v) => number_format($v * 100, 1, ',', '.') . '%';
@endphp

<div class="mb-6">
    <h1 class="bd-h1">{{ $en ? 'ML Triage Settings' : 'Pengaturan AI' }}</h1>
    <p class="bd-subtitle">AI yang otomatis menentukan kategori, prioritas, dan bagian untuk setiap laporan baru</p>
</div>

{{-- Live retrain progress (polled) --}}
@if ($activeJobId)
    <div id="retrain-progress" data-job="{{ $activeJobId }}" class="bd-alert bd-alert-info mb-5">
        <span class="ml-spinner mt-0.5 size-4 shrink-0 animate-spin rounded-full border-2 border-sky-300 dark:border-sky-400/30 border-t-sky-700 dark:border-t-sky-300" aria-hidden="true"></span>
        <span><strong>Pelatihan ulang</strong> (proses {{ $activeJobId }}) — <span id="retrain-stage">memeriksa kemajuan…</span></span>
    </div>
@endif

<div class="space-y-5">
    {{-- Current models --}}
    <section class="bd-card">
        <h2 class="bd-card-title">{{ $en ? 'Current Models' : 'AI yang Dipakai Saat Ini' }}</h2>
        @if ($health && ($health['models'] ?? null))
            @if (($health['status'] ?? null) !== 'ok')
                <div class="bd-alert bd-alert-error mt-4">Ada file AI yang tidak ditemukan di server AI.</div>
            @endif
            <div class="mt-4 grid gap-3 md:grid-cols-3">
                @foreach ($models as $key => $meta)
                    @php
                        $m  = $health['models'][$key] ?? [];
                        $f1 = $m['f1'] ?? null;
                        $good = $f1 !== null && $f1 >= $meta['good'];
                    @endphp
                    <div class="rounded-xl border p-4 {{ ($m['exists'] ?? false) ? 'border-line' : 'border-amber-300 dark:border-amber-400/40 bg-amber-50/50 dark:bg-amber-500/10' }}">
                        <div class="flex items-center gap-2 text-sm font-semibold"><span class="flex size-7 items-center justify-center rounded-lg bg-sage text-brand">@include('partials.icon', ['name' => $meta['icon'], 'size' => 15])</span>{{ $meta['label'] }}</div>
                        <div class="mt-2 text-2xl font-bold {{ $good ? 'text-brand' : 'text-amber-700 dark:text-amber-300' }}">{{ $f1 !== null ? $pct($f1) : '—' }}</div>
                        <div class="text-xs text-muted">Skor ketepatan (F1) · {{ $meta['desc'] }}</div>
                        <div class="mt-2 truncate font-mono text-[11px] text-faint" title="{{ $m['file'] ?? '' }}">{{ $m['file'] ?? '—' }}</div>
                        @if ($key !== 'pic' && isset($mlStatus['current_champions'][$key]['trained_at']))
                            <div class="mt-1 text-xs text-muted">
                                Dilatih: {{ $mlStatus['current_champions'][$key]['trained_at'] === 'initial' ? 'pelatihan awal' : $mlStatus['current_champions'][$key]['trained_at'] }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-muted">Berjalan di <strong>{{ strtoupper($health['device'] ?? 'cpu') }}</strong></p>
        @else
            <div class="bd-alert bd-alert-warning mt-4">Layanan AI sedang tidak tersedia. Pastikan server Python berjalan di port 8001.</div>
        @endif
    </section>

    {{-- Training data --}}
    <section class="bd-card">
        <h2 class="bd-card-title">{{ $en ? 'Training Data' : 'Data Pelatihan' }}</h2>
        @if ($mlStatus && ! isset($tickets['error']))
            <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ([
                    [$approved, 'Disetujui', 'Saran AI dibenarkan admin'],
                    [$overridden, 'Diubah admin', 'Saran AI dikoreksi admin'],
                    [$total, 'Total laporan berlabel', 'Bisa dipakai untuk melatih AI'],
                    [$required, 'Jumlah minimum', 'Sebelum AI boleh dilatih ulang'],
                ] as [$value, $label, $sub])
                    <div class="rounded-xl bg-page p-4">
                        <div class="text-2xl font-bold">{{ $value }}</div>
                        <div class="text-sm font-semibold">{{ $label }}</div>
                        <div class="text-xs text-muted">{{ $sub }}</div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex items-center gap-3">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-hover">
                    <div class="h-full rounded-full {{ $ready ? 'bg-[#1A4731]' : 'bg-amber-500' }}" style="width: {{ $progress }}%"></div>
                </div>
                <span class="text-[13px] font-semibold tabular-nums">{{ $total }} / {{ $required }}</span>
                @if ($ready)
                    <span class="bd-badge bd-tone-green"><span class="bd-dot"></span>Siap</span>
                @endif
            </div>
        @else
            <p class="mt-3 text-sm text-faint">Tidak bisa mengambil status data pelatihan dari layanan AI.</p>
        @endif
    </section>

    {{-- Retrain --}}
    <section class="bd-card">
        <h2 class="bd-card-title">{{ $en ? 'Retrain Models' : 'Latih Ulang AI' }}</h2>
        <p class="mt-2 max-w-3xl text-sm leading-relaxed text-muted">
            Pelatihan ulang menggabungkan {{ $total }} laporan berlabel di atas dengan data
            latihan buatan, dan laporan asli diberi bobot {{ $weight }}×. AI kategori dan prioritas
            yang baru diuji dengan <strong class="text-ink">soal uji yang sama</strong> seperti AI yang dipakai sekarang,
            dan hanya menggantikannya jika skornya lebih tinggi. AI penentu bagian tidak dilatih ulang.
        </p>

        @php
            // Say what the AI server really has (/predict/health "device"):
            // the live VM is CPU-only, a dev PC may have a GPU (cuda) — DO2
            $onGpu = str_starts_with((string) ($health['device'] ?? 'cpu'), 'cuda');
            $retrainTime = $onGpu ? 'sekitar satu jam' : 'beberapa jam';
        @endphp
        <div class="mt-4">
            @if ($running || $activeJobId)
                <button class="bd-btn bd-btn-secondary" disabled>Pelatihan ulang sedang berjalan…</button>
            @elseif ($ready && $mlStatus)
                <form method="POST" action="{{ route('admin.ml.retrain') }}"
                      onsubmit="return confirm('Mulai pelatihan ulang? Proses berjalan di latar belakang di server AI dan bisa memakan waktu {{ $retrainTime }}.')">
                    @csrf
                    <button type="submit" class="bd-btn bd-btn-primary">@include('partials.icon', ['name' => 'refresh', 'size' => 16]) Latih Ulang AI</button>
                </form>
            @else
                <button class="bd-btn bd-btn-secondary" disabled>
                    @include('partials.icon', ['name' => 'refresh', 'size' => 16]) Latih Ulang AI{{ $mlStatus ? ' (perlu ' . max(0, $required - $total) . ' laporan lagi)' : '' }}
                </button>
            @endif
        </div>

        <p class="mt-4 rounded-xl bg-page px-4 py-3 text-[13px] text-muted">
            <strong class="text-ink">Catatan:</strong>
            @if ($onGpu)
                pelatihan berjalan di GPU server AI dan bisa memakan waktu sekitar satu jam.
            @else
                server AI ini berjalan tanpa GPU, jadi pelatihan bisa memakan waktu beberapa jam dan memakai
                banyak memori. Sebaiknya dijalankan saat kantor sepi.
            @endif
            Penentuan kategori laporan tetap berjalan, tetapi mungkin lebih lambat sampai selesai.
        </p>
    </section>

    {{-- History --}}
    @if (! empty($history))
        <section class="bd-card overflow-hidden !p-0">
            <h2 class="bd-card-title px-5 pt-5 pb-3 sm:px-6">Riwayat pelatihan ulang</h2>
            <table class="bd-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Skor kategori (lama @include('partials.icon', ['name' => 'arrow-right', 'size' => 14, 'class' => 'inline -mt-0.5']) baru)</th>
                        <th>Skor prioritas (lama @include('partials.icon', ['name' => 'arrow-right', 'size' => 14, 'class' => 'inline -mt-0.5']) baru)</th>
                        <th>Laporan asli</th>
                        <th>Durasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $run)
                        <tr>
                            <td data-label="Tanggal" class="whitespace-nowrap">
                                {{ isset($run['timestamp']) ? \Carbon\Carbon::parse($run['timestamp'])->locale('id')->translatedFormat('d M Y, H:i') : '—' }}
                            </td>
                            @foreach (['category', 'priority'] as $key)
                                @php $r = $run[$key] ?? []; @endphp
                                <td data-label="Skor {{ $key === 'category' ? 'kategori' : 'prioritas' }}">
                                    <span class="inline-flex items-center gap-1 tabular-nums">
                                        {{ isset($r['champion_f1']) ? $pct($r['champion_f1']) : '—' }} @include('partials.icon', ['name' => 'arrow-right', 'size' => 13])
                                        {{ isset($r['challenger_f1']) ? $pct($r['challenger_f1']) : '—' }}
                                    </span>
                                    @if ($r['deployed'] ?? false)
                                        <span class="bd-badge bd-tone-green ml-1">Dipakai</span>
                                    @else
                                        <span class="bd-badge bd-tone-gray ml-1">Tetap yang lama</span>
                                    @endif
                                </td>
                            @endforeach
                            <td data-label="Laporan asli">{{ $run['real_tickets_used'] ?? '—' }}</td>
                            <td data-label="Durasi">{{ isset($run['elapsed_seconds']) ? round($run['elapsed_seconds'] / 60) . ' menit' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</div>
@endsection

@if ($activeJobId)
@push('scripts')
<script>
(function () {
    const box   = document.getElementById('retrain-progress');
    const stage = document.getElementById('retrain-stage');
    const url   = @json(route('admin.ml.status')) + '?job_id=' + encodeURIComponent(box.dataset.job);
    const tones = { 'alert-success': 'bd-alert-success', 'alert-warning': 'bd-alert-warning', 'alert-error': 'bd-alert-error' };

    const labels = {
        started:             'memulai…',
        exporting:           'menyiapkan laporan berlabel…',
        training_category:   'melatih AI kategori…',
        evaluating_category: 'membandingkan AI kategori baru dengan yang lama…',
        training_priority:   'melatih AI prioritas…',
        evaluating_priority: 'membandingkan AI prioritas baru dengan yang lama…',
    };

    function finish(cls, text) {
        clearInterval(timer);
        box.className = 'bd-alert mb-5 ' + tones[cls];
        box.querySelector('.ml-spinner')?.remove();
        stage.textContent = text;
    }

    function outcome(r, name) {
        if (!r) return '';
        return r.deployed
            ? name + ' lebih baik (' + (r.challenger_f1 * 100).toFixed(1) + '%) dan sekarang dipakai'
            : name + ' tetap memakai yang lama';
    }

    function poll() {
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                const s = data.status;
                if (labels[s]) {
                    stage.textContent = labels[s];
                } else if (s === 'complete') {
                    const res = data.result || {};
                    finish('alert-success', 'selesai — '
                        + outcome(res.category, 'Kategori') + '; '
                        + outcome(res.priority, 'Prioritas') + '. Memuat ulang…');
                    setTimeout(() => location.reload(), 4000);
                } else if (s === 'skipped') {
                    finish('alert-warning', 'dilewati — ' + ((data.result || {}).reason || ''));
                } else if (s === 'error') {
                    finish('alert-error', 'gagal — ' + ((data.result || {}).error || data.error || 'kesalahan tidak diketahui'));
                } else if (s === 'already_running') {
                    finish('alert-warning', 'pelatihan ulang lain sedang berjalan.');
                } else if (s === 'not_found') {
                    finish('alert-warning', 'proses tidak lagi terpantau (server AI dimulai ulang?).');
                }
            })
            .catch(() => { stage.textContent = 'layanan AI tidak terjangkau, mencoba lagi…'; });
    }

    const timer = setInterval(poll, 10000);
    poll();
})();
</script>
@endpush
@endif
