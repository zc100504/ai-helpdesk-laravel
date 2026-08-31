@props(['size' => 'sm'])

@if($size === 'lg')
    {{-- Large version — auth pages' left panel illustration --}}
    <div class="art brand-illustration-lg">
        <svg viewBox="0 0 240 200" xmlns="http://www.w3.org/2000/svg">
            <rect x="10" y="150" width="220" height="5" rx="2.5" fill="rgba(255,255,255,0.15)"/>
            <rect x="66" y="90" width="108" height="62" rx="4" fill="rgba(255,255,255,0.10)" stroke="#F4C842" stroke-width="3"/>
            <path d="M52 94 L120 46 L188 94 Z" fill="#C8961E"/>
            <rect x="102" y="118" width="30" height="34" rx="2" fill="rgba(255,255,255,0.18)"/>
            <rect x="76" y="102" width="20" height="20" rx="2" fill="#F4C842" opacity="0.7"/>
            <rect x="144" y="102" width="20" height="20" rx="2" fill="#F4C842" opacity="0.7"/>
            <line x1="120" y1="46" x2="120" y2="26" stroke="#F4C842" stroke-width="3" stroke-linecap="round"/>
            <circle cx="120" cy="22" r="6" fill="#F4C842"/>
        </svg>
    </div>
@else
    {{-- Small version — navbar brand mark --}}
    <div class="nav-brand-mark">
        <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
            <rect width="32" height="32" rx="8" fill="rgba(255,255,255,0.15)"/>
            <path d="M16 7L27 15.5V26H21V20H11V26H5V15.5L16 7Z" fill="#F4C842" stroke="none"/>
            <rect x="13" y="20" width="6" height="6" rx="1" fill="#1A4731"/>
            <rect x="9" y="16" width="4" height="4" rx="0.5" fill="#1A4731" opacity="0.6"/>
            <rect x="19" y="16" width="4" height="4" rx="0.5" fill="#1A4731" opacity="0.6"/>
        </svg>
    </div>
@endif
