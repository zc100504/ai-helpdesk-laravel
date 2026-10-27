@extends('layouts.staff')

@section('title', 'Dasbor')

@section('content')
@php
    $en   = $lang === 'en';
    $t    = $d['tickets'];
    $v    = $d['villagers'];
    $days = $d['days'];

    $num = fn ($n, $dec = 0) => number_format($n, $dec, ',', '.');

    /**
     * Change vs the previous period of the same length.
     * $kind: 'pct' (relative %), 'points' (difference in %-points), 'abs' (difference in $unit)
     * $good: 'up' | 'down' | null (neutral — e.g. more reports is neither good nor bad)
     */
    $delta = function ($cur, $prev, string $kind = 'pct', ?string $good = 'up', string $unit = '') use ($num) {
        if ($cur === null || $prev === null || ($kind === 'pct' && $prev == 0)) {
            return null;
        }
        $diff = $kind === 'pct' ? ($cur - $prev) / $prev * 100 : $cur - $prev;
        $arrow = view('partials.icon', ['name' => $diff > 0 ? 'arrow-up' : ($diff < 0 ? 'arrow-down' : 'minus'), 'size' => 12, 'stroke' => 2.4])->render();
        $text = match ($kind) {
            'pct'    => $num(abs(round($diff))) . '%',
            'points' => $num(abs(round($diff))) . ' poin',
            default  => $num(abs($diff), 1) . ' ' . $unit,
        };
        $tone = 'text-muted';
        if ($diff != 0 && $good !== null) {
            $tone = ($diff > 0) === ($good === 'up') ? 'text-green-700 dark:text-green-400' : 'text-red-600 dark:text-red-400';
        }
        return ['icon' => $arrow, 'text' => $text, 'tone' => $tone];
    };

    $statusMeta = [
        'open'         => ['Belum ditangani',  '--viz-open'],
        'in_progress'  => ['Sedang ditangani', '--viz-progress'],
        'Ditangguhkan' => ['Ditangguhkan',     '--viz-hold'],
        'resolved'     => ['Selesai',          '--viz-done'],
    ];
    $statusTotal = array_sum($t['status']);

    $priorityLabels = ['darurat' => 'Darurat', 'tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'];
    $catMax  = max($t['categories'] ?: [0]);
    $prioMax = max($t['priority'] ?: [0]);
    $rateMax = max($t['rating']['dist'] ?: [0]);

    $tiles = [
        ['Laporan masuk', $num($t['total']), '', $delta($t['total'], $t['prev_total'], 'pct', null)],
        ['Selesai tepat waktu', $t['on_time'] !== null ? $t['on_time'] . '%' : '—', '', $delta($t['on_time'], $t['on_time_prev'], 'points', 'up')],
        ['Rata-rata waktu penyelesaian', $t['resolution_days'] !== null ? $num($t['resolution_days'], 1) . ' hari' : '—', '', $delta($t['resolution_days'], $t['resolution_days_prev'], 'abs', 'down', 'hari')],
        ['Kepuasan warga', $t['rating']['avg'] !== null ? $num($t['rating']['avg'], 1) : '—', '/5', $delta($t['rating']['avg'], $t['rating_prev'], 'abs', 'up', 'bintang')],
    ];
    $userTiles = [
        ['Akun warga', $num($v['total']), $v['inactive'] . ' nonaktif · sepanjang waktu'],
        ['Warga baru mendaftar', $num($v['new']), $delta($v['new'], $v['prev_new'], 'pct', 'up')],
        ['Warga aktif', $num($v['active']), $delta($v['active'], $v['prev_active'], 'pct', 'up')],
        ['Diselesaikan Sari tanpa laporan', $v['chats']['by_sari_rate'] !== null ? $v['chats']['by_sari_rate'] . '%' : '—', $v['chats']['by_sari'] . ' dari ' . $v['chats']['total'] . ' percakapan'],
    ];

    $tile      = 'bd-card !p-5';
    $tileLabel = 'text-[13px] font-semibold text-muted';
    $tileValue = 'mt-1.5 text-[28px] leading-tight font-bold';
    $cardHead  = 'mb-4';
    $bar       = 'viz-bar block h-2.5 min-w-0.5 rounded-r bg-[var(--viz-series)]';
@endphp

{{-- One delta line under a stat tile --}}
@php
    $deltaLine = function ($delta) use ($days) {
        if (! $delta) {
            return '<span class="text-faint">Belum ada data pembanding</span>';
        }
        return '<span class="inline-flex items-center gap-0.5 font-bold ' . $delta['tone'] . '">' . $delta['icon'] . e($delta['text']) . '</span>'
             . ' <span class="text-faint">dari ' . $days . ' hari sebelumnya</span>';
    };
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="bd-h1">{{ $en ? 'Dashboard' : 'Dasbor' }}</h1>
        <p class="bd-subtitle">
            Ringkasan layanan Bantu Desa ·
            {{ \Carbon\Carbon::parse($d['from'])->locale('id')->translatedFormat('j M') }} –
            {{ \Carbon\Carbon::parse($d['to'])->locale('id')->translatedFormat('j M Y') }}
        </p>
    </div>
    {{-- Period filter: scopes every number on the page --}}
    <nav aria-label="Periode" class="flex gap-1 rounded-full border border-line bg-surface p-1">
        @foreach ($periods as $p)
            <a href="{{ route('admin.dashboard', ['days' => $p]) }}" @if ($p === $days) aria-current="true" @endif
               class="rounded-full px-3.5 py-1.5 text-[13px] font-semibold text-muted transition-colors hover:bg-hover aria-[current]:bg-[#1A4731] aria-[current]:text-white dark:aria-[current]:bg-[#2A6B4B] focus-visible:outline-2 focus-visible:outline-[#2A6B4B]">{{ $p }} hari</a>
        @endforeach
    </nav>
</div>

{{-- ══════════ Headline tiles ══════════ --}}
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    @foreach ($tiles as [$label, $value, $unit, $change])
        <div class="{{ $tile }}">
            <div class="{{ $tileLabel }}">{{ $label }}</div>
            <div class="{{ $tileValue }}">{{ $value }}@if ($unit)<span class="ml-0.5 text-base font-semibold text-faint">{{ $unit }}</span>@endif</div>
            <div class="mt-1 text-xs leading-snug">{!! $deltaLine($change) !!}</div>
        </div>
    @endforeach
</div>

{{-- ══════════ Reports ══════════ --}}
<div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <section class="bd-card">
        <header class="{{ $cardHead }}">
            <h2 class="bd-card-title">{{ $en ? 'Reports received' : 'Laporan masuk' }}</h2>
            <p class="bd-card-sub">Jumlah laporan per {{ $d['weekly'] ? '7 hari' : 'hari' }}</p>
        </header>
        @include('admin.dashboard.partials.area-chart', [
            'points'  => $t['trend'],
            'weekly'  => $d['weekly'],
            'name'    => 'laporan',
            'caption' => 'Jumlah laporan masuk per ' . ($d['weekly'] ? '7 hari' : 'hari'),
        ])
    </section>

    <section class="bd-card relative flex flex-col" data-viz-card>
        <header class="{{ $cardHead }}">
            <h2 class="bd-card-title">{{ $en ? 'Report status' : 'Status laporan' }}</h2>
            <p class="bd-card-sub">Laporan dalam periode ini, menurut status sekarang</p>
        </header>
        @if ($statusTotal === 0)
            <p class="text-sm text-faint">Belum ada laporan dalam periode ini.</p>
        @else
            <div class="mb-4 flex h-3.5 gap-0.5" role="img" aria-label="Status laporan">
                @foreach ($statusMeta as $key => [$label, $var])
                    @continue($t['status'][$key] === 0)
                    @php $share = round($t['status'][$key] / $statusTotal * 100); @endphp
                    <span class="viz-seg min-w-1.5 basis-0 first:rounded-l last:rounded-r" tabindex="0"
                          style="--i: {{ $loop->index }}; flex-grow: {{ $t['status'][$key] }}; background: var({{ $var }})"
                          data-tip="{{ $t['status'][$key] }} laporan" data-tip-label="{{ $label }} · {{ $share }}%"></span>
                @endforeach
            </div>
            <ul class="space-y-2.5">
                @foreach ($statusMeta as $key => [$label, $var])
                    <li class="flex items-center gap-2.5 text-sm">
                        <span class="size-2.5 shrink-0 rounded-sm" style="background: var({{ $var }})"></span>
                        <span class="flex-1 text-muted">{{ $label }}</span>
                        <span class="font-bold tabular-nums">{{ $t['status'][$key] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('admin.tickets.index') }}" class="bd-link mt-auto inline-flex items-center gap-1 self-start pt-4 text-[13px]">Buka Laporan Masuk @include('partials.icon', ['name' => 'chevron-right', 'size' => 14, 'stroke' => 2.4])</a>
    </section>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <section class="bd-card relative" data-viz-card>
        <header class="{{ $cardHead }}">
            <h2 class="bd-card-title">{{ $en ? 'By category' : 'Menurut kategori' }}</h2>
            <p class="bd-card-sub">Kategori akhir (setelah ditinjau admin)</p>
        </header>
        @if (! $t['categories'])
            <p class="text-sm text-faint">Belum ada laporan berkategori dalam periode ini.</p>
        @else
            <ol class="space-y-3">
                @foreach ($t['categories'] as $name => $count)
                    <li>
                        <span class="text-[13px] text-muted">{{ $name }}</span>
                        <span class="mt-1 flex items-center gap-2">
                            <span class="{{ $bar }}" style="--i: {{ $loop->index }}; width: calc((100% - 32px) * {{ $count / $catMax }})" tabindex="0"
                                  data-tip="{{ $count }} laporan" data-tip-label="{{ $name }}"></span>
                            <span class="text-[13px] font-bold tabular-nums">{{ $count }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <section class="bd-card relative" data-viz-card>
        <header class="{{ $cardHead }}">
            <h2 class="bd-card-title">{{ $en ? 'By priority' : 'Menurut prioritas' }}</h2>
            <p class="bd-card-sub">Prioritas akhir, dari paling mendesak</p>
        </header>
        @if ($prioMax === 0)
            <p class="text-sm text-faint">Belum ada laporan berprioritas dalam periode ini.</p>
        @else
            <ol class="space-y-3">
                @foreach ($t['priority'] as $level => $count)
                    <li>
                        <span class="text-[13px] text-muted">{{ $priorityLabels[$level] }}</span>
                        <span class="mt-1 flex items-center gap-2">
                            <span class="{{ $bar }}" style="--i: {{ $loop->index }}; width: calc((100% - 32px) * {{ $count / $prioMax }})" tabindex="0"
                                  data-tip="{{ $count }} laporan" data-tip-label="{{ $priorityLabels[$level] }}"></span>
                            <span class="text-[13px] font-bold tabular-nums">{{ $count }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="mt-5 grid gap-5 border-t border-line-soft pt-5 sm:grid-cols-2">
            <div>
                <div class="{{ $tileLabel }}">Saran AI disetujui</div>
                <div class="mt-1 text-2xl font-bold">{{ $t['ai']['rate'] !== null ? $t['ai']['rate'] . '%' : '—' }}</div>
                <div class="mt-0.5 text-xs text-faint">{{ $t['ai']['approved'] }} disetujui · {{ $t['ai']['overridden'] }} diubah admin</div>
            </div>
            <div>
                <div class="{{ $tileLabel }}">Penilaian warga</div>
                @if ($t['rating']['total'] === 0)
                    <p class="mt-1 text-xs text-faint">Belum ada penilaian dalam periode ini.</p>
                @else
                    <ol class="mt-2 space-y-1.5">
                        @foreach ($t['rating']['dist'] as $stars => $count)
                            <li class="grid grid-cols-[34px_1fr] items-center text-[13px]">
                                <span class="inline-flex items-center gap-0.5 text-muted">{{ $stars }} @include('partials.icon', ['name' => 'star', 'size' => 12, 'fill' => true, 'class' => 'text-amber-500'])</span>
                                <span class="flex items-center gap-2">
                                    <span class="{{ $bar }}" style="--i: {{ $loop->index }}; width: calc((100% - 28px) * {{ $rateMax ? $count / $rateMax : 0 }})" tabindex="0"
                                          data-tip="{{ $count }} penilaian" data-tip-label="{{ $stars }} bintang"></span>
                                    <span class="font-bold tabular-nums">{{ $count }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </section>
</div>

{{-- ══════════ Villagers & usage ══════════ --}}
<h2 class="mt-10 mb-4 text-lg font-bold">{{ $en ? 'Villagers & usage' : 'Warga & penggunaan layanan' }}</h2>

<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    @foreach ($userTiles as [$label, $value, $sub])
        <div class="{{ $tile }}">
            <div class="{{ $tileLabel }}">{{ $label }}</div>
            <div class="{{ $tileValue }}">{{ $value }}</div>
            <div class="mt-1 text-xs leading-snug">{!! is_string($sub) ? '<span class="text-faint">' . e($sub) . '</span>' : $deltaLine($sub) !!}</div>        </div>
    @endforeach
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <section class="bd-card relative" data-viz-card>
        <header class="{{ $cardHead }}">
            <h2 class="bd-card-title">{{ $en ? 'New villager accounts' : 'Pendaftaran warga baru' }}</h2>
            <p class="bd-card-sub">Akun warga baru per {{ $d['weekly'] ? '7 hari' : 'hari' }}</p>
        </header>
        @include('admin.dashboard.partials.column-chart', [
            'points'  => $v['new_trend'],
            'weekly'  => $d['weekly'],
            'name'    => 'warga',
            'caption' => 'Jumlah warga baru mendaftar per ' . ($d['weekly'] ? '7 hari' : 'hari'),
        ])
    </section>

    <section class="bd-card">
        <header class="{{ $cardHead }}">
            <h2 class="bd-card-title">{{ $en ? 'Chats with Sari' : 'Percakapan dengan Sari' }}</h2>
            <p class="bd-card-sub">Percakapan yang dimulai dalam periode ini</p>
        </header>
        <dl class="divide-y divide-line-soft text-sm">
            @foreach ([
                ['Total percakapan', $v['chats']['total']],
                ['Tanpa akun (tamu)', $v['chats']['guest']],
                ['Dengan akun warga', $v['chats']['total'] - $v['chats']['guest']],
                ['Selesai tanpa laporan', $v['chats']['by_sari']],
            ] as [$label, $value])
                <div class="flex justify-between gap-3 py-2.5 first:pt-0">
                    <dt class="text-muted">{{ $label }}</dt>
                    <dd class="font-bold tabular-nums">{{ $num($value) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-4 text-xs leading-relaxed text-faint">
            <strong class="text-muted">Warga aktif</strong> = warga yang mengirim pesan ke Sari atau membuat laporan dalam periode ini.
            <strong class="text-muted">Selesai tanpa laporan</strong> = percakapan yang tidak berujung saran untuk membuat laporan.
        </p>
    </section>
</div>

<p class="mt-4 text-right text-xs text-faint">Angka diperbarui setiap 5 menit.</p>
@endsection

@push('scripts')
<script>
// Hover / focus readouts. Labels come from data → always textContent.
(function () {
    function show(tip, value, label, left, top) {
        tip.replaceChildren();
        const strong = document.createElement('strong');
        strong.textContent = value;
        const span = document.createElement('span');
        span.textContent = label;
        tip.append(strong, span);
        tip.hidden = false;
        // Keep the tooltip inside its container
        const max = tip.parentElement.clientWidth - tip.offsetWidth - 4;
        tip.style.left = Math.max(4, Math.min(left - tip.offsetWidth / 2, max)) + 'px';
        tip.style.top  = Math.max(0, top - tip.offsetHeight - 10) + 'px';
    }

    // Area chart: the crosshair snaps to the nearest day / 7-day block
    document.querySelectorAll('[data-viz="area"]').forEach(function (box) {
        const points = JSON.parse(box.dataset.points);
        const unit   = box.dataset.unit;
        const svg    = box.querySelector('svg');
        const cross  = box.querySelector('.viz-crosshair');
        const dot    = box.querySelector('.viz-focus-dot');
        const tip    = box.querySelector('.viz-tip');

        function on(e) {
            const p = points[e.currentTarget.dataset.i];
            cross.setAttribute('x1', p.x); cross.setAttribute('x2', p.x); cross.hidden = false;
            dot.setAttribute('cx', p.x); dot.setAttribute('cy', p.y); dot.hidden = false;
            const scale = svg.getBoundingClientRect().width / svg.viewBox.baseVal.width;
            show(tip, p.v + ' ' + unit, p.l, p.x * scale, p.y * scale);
        }
        function off() { cross.hidden = dot.hidden = tip.hidden = true; }

        box.querySelectorAll('.viz-hit').forEach(function (hit) {
            hit.addEventListener('pointerenter', on);
            hit.addEventListener('focus', on);
            hit.addEventListener('pointerleave', off);
            hit.addEventListener('blur', off);
        });
    });

    // Columns, bars and stacked segments: the mark is the hit target
    document.querySelectorAll('[data-viz-card]').forEach(function (card) {
        const marks = card.querySelectorAll('[data-tip]');
        if (!marks.length) return;
        const tip = document.createElement('div');
        tip.className = 'viz-tip';
        tip.hidden = true;
        card.appendChild(tip);

        function on(e) {
            const el = e.currentTarget;
            const r = el.getBoundingClientRect(), c = card.getBoundingClientRect();
            show(tip, el.dataset.tip, el.dataset.tipLabel, r.left - c.left + r.width / 2, r.top - c.top);
        }
        function off() { tip.hidden = true; }
        marks.forEach(function (el) {
            el.addEventListener('pointerenter', on);
            el.addEventListener('focus', on);
            el.addEventListener('pointerleave', off);
            el.addEventListener('blur', off);
        });
    });
})();
</script>
@endpush
