{{--
    "Lihat tabel" under a dashboard chart — the chart's values as text.
    Village volumes are low, so most days are 0: only days with data are
    listed, in a box about five rows tall that scrolls (sticky header).
    Uses the including chart's $points, $weekly, $name, $caption.
--}}
@php
    $rows = array_values(array_filter($points, fn ($p) => $p['count'] > 0));
    $cell = 'border-b border-line-soft px-2 py-1.5';
@endphp
<details class="mt-3 text-[13px]">
    <summary class="w-max cursor-pointer font-semibold text-brand">Lihat tabel</summary>
    @if (! $rows)
        <p class="mt-2 text-faint">Belum ada {{ $name }} dalam periode ini.</p>
    @else
        <p class="mt-1.5 text-xs text-faint">{{ count($rows) }} dari {{ count($points) }} {{ $weekly ? 'blok 7 hari' : 'hari' }} ada {{ $name }}; yang kosong tidak ditampilkan.</p>
        <div class="mt-2 max-h-[11.25rem] overflow-y-auto rounded-lg border border-line-soft">
            <table class="w-full tabular-nums">
                <caption class="sr-only">{{ $caption }}</caption>
                <thead class="sticky top-0 bg-surface">
                    <tr class="text-left text-muted">
                        <th class="{{ $cell }} font-semibold">{{ $weekly ? '7 hari mulai' : 'Tanggal' }}</th>
                        <th class="{{ $cell }} text-right font-semibold">Jumlah {{ $name }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $p)
                        <tr>
                            <td class="{{ $cell }}">{{ \Carbon\Carbon::parse($p['date'])->locale('id')->translatedFormat('l, j F Y') }}</td>
                            <td class="{{ $cell }} text-right font-semibold">{{ $p['count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</details>
