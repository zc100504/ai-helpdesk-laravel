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
<link rel="apple-touch-icon" href="{{ asset('img/icon-192.png') }}">

{{-- Villager-facing pages only — admin is always Indonesian, no toggle --}}
@unless(request()->is('admin/*'))
<script src="{{ asset('js/lang.js') }}" defer></script>
@endunless
