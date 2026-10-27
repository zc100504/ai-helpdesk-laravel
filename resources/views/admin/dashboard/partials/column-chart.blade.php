{{--
    Column chart (one bar per day / 7-day block), server-side inline SVG —
    the CSP blocks chart libraries from a CDN. Each column is its own
    hover/focus target ([data-tip], script in admin/dashboard/index; the
    parent card needs data-viz-card). Grow-in animation is CSS (app.css).
    Params: $points (list of ['date' => Y-m-d, 'count' => int]), $weekly,
            $name (what is counted, e.g. "laporan"), $caption (table caption)
--}}
@php
    $W = 640; $H = 220;
    $padL = 30; $padR = 8; $padT = 18; $padB = 28;
    $plotW = $W - $padL - $padR;
    $plotH = $H - $padT - $padB;
    $base  = $padT + $plotH;

    $values = array_column($points, 'count');
    $n      = count($values);
    $max    = max($values ?: [0]);

    // Clean, even top tick so the middle gridline is a whole number too
    $yMax = 2;
    if ($max > 2) {
        $pow = 10 ** floor(log10($max));
        foreach ([1, 2, 4, 5, 10] as $m) {
            $candidate = $m * $pow;
            if ($candidate >= $max && $candidate % 2 === 0) { $yMax = (int) $candidate; break; }
        }
    }
    $y = fn ($v) => $base - ($v / $yMax) * $plotH;

    // Columns: <= 24px thick, never filling the slot (the leftover is air)
    $slot = $plotW / max(1, $n);
    $barW = min(24, $slot * 0.62);
    $cx   = fn ($i) => $padL + $slot * ($i + 0.5);

    // 4px rounded data-end, square at the baseline
    $column = function ($i, $v) use ($cx, $barW, $base, $y) {
        $x0 = $cx($i) - $barW / 2; $x1 = $x0 + $barW; $top = $y($v);
        $r  = min(4, $barW / 2, $base - $top);
        return sprintf('M%.1f %.1f V%.1f Q%.1f %.1f %.1f %.1f H%.1f Q%.1f %.1f %.1f %.1f V%.1f Z',
            $x0, $base, $top + $r, $x0, $top, $x0 + $r, $top, $x1 - $r, $x1, $top, $x1, $top + $r, $base);
    };

    // Weekly = 7-day blocks counted from the period's first day
    $label = function ($date, $long = false) use ($weekly) {
        $d = \Carbon\Carbon::parse($date)->locale('id');
        if (! $long) return $d->translatedFormat('j M');
        return ($weekly ? '7 hari mulai ' : '') . $d->translatedFormat('j F Y');
    };
    $peak   = $max > 0 ? array_search($max, $values, true) : null; // the one direct label
    $xTicks = array_unique([0, intdiv($n - 1, 2), $n - 1]);
@endphp
<div class="viz-cols">
    <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="{{ $caption }}" class="block h-auto w-full overflow-visible">
        @foreach([0, $yMax / 2, $yMax] as $tick)
            <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" class="viz-grid"/>
            <text x="{{ $padL - 8 }}" y="{{ $y($tick) + 4 }}" text-anchor="end" class="viz-tick">{{ $tick }}</text>
        @endforeach

        @foreach($xTicks as $i)
            <text x="{{ $cx($i) }}" y="{{ $H - 8 }}" class="viz-tick"
                  text-anchor="{{ $i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle') }}">{{ $label($points[$i]['date']) }}</text>
        @endforeach

        @foreach($points as $i => $p)
            {{-- Slot = hit target (full height, wider than the bar) --}}
            <g class="viz-col-slot" tabindex="0" style="--i: {{ $i }}"
               data-tip="{{ $p['count'] }} {{ $name }}" data-tip-label="{{ $label($p['date'], true) }}"
               aria-label="{{ $label($p['date'], true) }}: {{ $p['count'] }} {{ $name }}">
                <rect class="viz-col-hit" x="{{ $padL + $slot * $i }}" y="{{ $padT }}" width="{{ $slot }}" height="{{ $plotH }}"/>
                @if ($p['count'] > 0)
                    <path class="viz-col" d="{{ $column($i, $p['count']) }}"/>
                @endif
            </g>
        @endforeach

        @if ($peak !== null)
            <text x="{{ $cx($peak) }}" y="{{ $y($max) - 6 }}" text-anchor="middle" class="viz-end-label">{{ $max }}</text>
        @else
            {{-- Between the top and middle gridlines, so no line runs through it --}}
            <text x="{{ $padL + $plotW / 2 }}" y="{{ $padT + $plotH / 4 + 5 }}" text-anchor="middle" class="viz-empty">Belum ada {{ $name }} dalam periode ini</text>
        @endif
    </svg>

    @include('admin.dashboard.partials.chart-table')
</div>
