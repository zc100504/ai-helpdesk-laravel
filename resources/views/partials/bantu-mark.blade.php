{{--
    Bantu Desa icon mark — hex core + chat bubble, ticket stub and
    people-cluster arms. Usage:
    @include('partials.bantu-mark', ['size' => 40])                      on light
    @include('partials.bantu-mark', ['color' => '#fff', 'cut' => '#0F2A1D'])  on dark
    `cut` is the colour of the details punched out of the bubble/ticket.
--}}
@php
    $size  = $size  ?? 44;
    $color = $color ?? '#1A4731';
    $cut   = $cut   ?? '#FFFFFF';
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <polygon points="26,8 38,15 38,29 26,36 14,29 14,15" fill="{{ $color }}" opacity="0.12"/>
    <polygon points="26,12 34.7,17 34.7,27 26,32 17.3,27 17.3,17" fill="{{ $color }}" opacity="0.22"/>
    <circle cx="26" cy="22" r="5.5" fill="{{ $color }}"/>
    <line x1="30.5" y1="19.5" x2="41" y2="11" stroke="{{ $color }}" stroke-width="1.8" stroke-linecap="round"/>
    <rect x="37" y="4" width="12" height="9" rx="3" fill="{{ $color }}"/>
    <polygon points="39,13 43,13 41,16" fill="{{ $color }}"/>
    <circle cx="40" cy="8.5" r="1" fill="{{ $cut }}"/>
    <circle cx="43" cy="8.5" r="1" fill="{{ $cut }}"/>
    <circle cx="46" cy="8.5" r="1" fill="{{ $cut }}"/>
    <line x1="31.5" y1="26" x2="41" y2="36" stroke="{{ $color }}" stroke-width="1.8" stroke-linecap="round"/>
    <rect x="38" y="33" width="13" height="9" rx="2.5" fill="{{ $color }}"/>
    <line x1="43.5" y1="33" x2="43.5" y2="42" stroke="{{ $cut }}" stroke-width="1.2" stroke-dasharray="1.5 1.5"/>
    <circle cx="40.5" cy="37.5" r="0.9" fill="{{ $cut }}"/>
    <line x1="20.5" y1="23.5" x2="7" y2="30" stroke="{{ $color }}" stroke-width="1.8" stroke-linecap="round"/>
    <circle cx="6" cy="26.5" r="2.8" fill="{{ $color }}"/>
    <circle cx="2" cy="33.5" r="2.2" fill="{{ $color }}" opacity="0.7"/>
    <circle cx="10" cy="33.5" r="2.2" fill="{{ $color }}" opacity="0.7"/>
</svg>
