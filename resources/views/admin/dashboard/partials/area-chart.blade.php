{{--
    Single-series trend (area) chart, drawn server-side as inline SVG (the
    CSP blocks chart libraries from a CDN). Hover/focus crosshair is wired up
    by the script in admin/dashboard/index; draw-in animation is CSS.
    Params: $points (list of ['date' => Y-m-d, 'count' => int]), $weekly,
            $name (what is counted, e.g. "laporan"), $caption (table caption)
--}}
@php
    $W = 640; $H = 220;
    $padL = 34; $padR = 44; $padT = 14; $padB = 28;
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

    $x = fn ($i) => $n > 1 ? $padL + $i * $plotW / ($n - 1) : $padL + $plotW / 2;
    $y = fn ($v) => $base - ($v / $yMax) * $plotH;

    // Weekly = 7-day blocks counted from the period's first day
    $label = function ($date, $long = false) use ($weekly) {
        $d = \Carbon\Carbon::parse($date)->locale('id');
        if (! $long) return $d->translatedFormat('j M');
        return ($weekly ? '7 hari mulai ' : '') . $d->translatedFormat('j F Y');
    };

    $coords = [];
    foreach ($values as $i => $v) {
        $coords[] = [round($x($i), 1), round($y($v), 1)];
    }
    $line = 'M' . implode(' L', array_map(fn ($c) => $c[0] . ' ' . $c[1], $coords));
    $area = $line . ' L' . $coords[$n - 1][0] . ' ' . $base . ' L' . $coords[0][0] . ' ' . $base . ' Z';
    [$endX, $endY] = $coords[$n - 1];

    // Readout data for the hover script
    $readout = [];
    foreach ($points as $i => $p) {
        $readout[] = ['x' => $coords[$i][0], 'y' => $coords[$i][1], 'v' => $p['count'], 'l' => $label($p['date'], true)];
    }
    $xTicks = array_unique([0, intdiv($n - 1, 2), $n - 1]);
@endphp
<div class="viz-area" data-viz="area" data-points='@json($readout)' data-unit="{{ $name }}">
    <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="{{ $caption }}" class="block h-auto w-full overflow-visible">
        @foreach([0, $yMax / 2, $yMax] as $tick)
            <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" class="viz-grid"/>
            <text x="{{ $padL - 8 }}" y="{{ $y($tick) + 4 }}" text-anchor="end" class="viz-tick">{{ $tick }}</text>
        @endforeach

        @foreach($xTicks as $i)
            <text x="{{ $coords[$i][0] }}" y="{{ $H - 8 }}" class="viz-tick"
                  text-anchor="{{ $i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle') }}">{{ $label($points[$i]['date']) }}</text>
        @endforeach

        <path d="{{ $area }}" class="viz-area-fill"/>
        <path d="{{ $line }}" class="viz-line" pathLength="1"/>

        {{-- Crosshair + focus dot (moved by the hover script) --}}
        <line class="viz-crosshair" x1="0" x2="0" y1="{{ $padT }}" y2="{{ $base }}" hidden/>
        <circle class="viz-dot viz-focus-dot" r="4" cx="0" cy="0" hidden/>

        {{-- End marker + direct label on the latest value --}}
        <circle class="viz-dot viz-end" r="4" cx="{{ $endX }}" cy="{{ $endY }}"/>
        <text x="{{ $endX + 9 }}" y="{{ $endY + 4 }}" class="viz-end-label">{{ $values[$n - 1] }}</text>

        {{-- Hit areas: one column per point, wider than the line itself --}}
        @foreach($coords as $i => $c)
            @php
                $left  = $i === 0 ? $padL : ($coords[$i - 1][0] + $c[0]) / 2;
                $right = $i === $n - 1 ? $W - $padR : ($c[0] + $coords[$i + 1][0]) / 2;
            @endphp
            <rect class="viz-hit" data-i="{{ $i }}" tabindex="0"
                  x="{{ $left }}" y="{{ $padT }}" width="{{ max(1, $right - $left) }}" height="{{ $plotH }}"
                  aria-label="{{ $readout[$i]['l'] }}: {{ $readout[$i]['v'] }} {{ $name }}"/>
        @endforeach
    </svg>
    <div class="viz-tip" hidden></div>

    @include('admin.dashboard.partials.chart-table')
</div>
