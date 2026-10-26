<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Nunito:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
<link rel="stylesheet" href="{{ asset('css/responsive.css') }}">

<!-- PWA / Mobile optimisation -->
<meta name="theme-color" content="#1A4731">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Desa Punggul">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

{{-- Villager-facing pages only — admin is always Indonesian, no toggle --}}
@unless(request()->is('admin/*'))
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="app-locale" content="{{ app()->getLocale() }}">
{{-- Anti-flash: hide the page until lang.js has swapped in the chosen
     language (lang.js applies it at DOMContentLoaded, after first paint
     would otherwise show the default text). lang-sync.js reveals it;
     the timeout is a failsafe if the scripts fail to load. --}}
<style>html.lang-pending body { visibility: hidden; }</style>
<script>
    document.documentElement.classList.add('lang-pending');
    setTimeout(function () { document.documentElement.classList.remove('lang-pending'); }, 1500);
</script>
<script src="{{ asset('js/lang.js') }}" defer></script>
<script src="{{ asset('js/lang-sync.js') }}" defer></script>
@endunless
