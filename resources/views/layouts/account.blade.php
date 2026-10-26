{{-- Villager account pages (profile, settings): layouts/villager shell +
     who's signed in, Profil/Pengaturan tabs and the 'status' flash.
     Pages fill @section('page'). --}}
@extends('layouts.villager')

@php
    $authUser = auth()->user();
    $tabFocus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]';
    $tabs = [
        'profile.edit'  => ['Profile', 'Profil'],
        'settings.edit' => ['Settings', 'Pengaturan'],
    ];
@endphp

@section('content')
    {{-- Who's signed in --}}
    <div class="flex items-center gap-4">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-[#1A4731] text-xl font-bold text-white">{{ mb_strtoupper(mb_substr($authUser->name, 0, 1)) }}</span>
        <div class="min-w-0">
            <h1 class="truncate text-xl font-bold tracking-[-0.02em] sm:text-2xl">{{ $authUser->name }}</h1>
            <p class="truncate text-sm text-[#4A5E50] dark:text-[#9AAEA1]">
                <x-t en="Villager" id="Warga" />@if ($authUser->phone ?? $authUser->email) · {{ $authUser->phone ?? $authUser->email }}@endif
            </p>
        </div>
    </div>

    {{-- Tabs --}}
    <nav aria-label="Akun" class="mt-6 inline-flex rounded-full border border-gray-200 dark:border-white/10 bg-white dark:bg-[#161E1A] p-1">
        @foreach ($tabs as $route => [$en, $id])
            @php $active = request()->routeIs($route); @endphp
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
               class="rounded-full px-4 py-1.5 text-sm font-medium transition-colors {{ $active ? 'bg-[#1A4731] text-white' : 'text-[#4A5E50] dark:text-[#9AAEA1] hover:text-[#1A4731] dark:hover:text-[#8FD3AC]' }} {{ $tabFocus }}">
                <x-t :en="$en" :id="$id" />
            </a>
        @endforeach
    </nav>

    @if (session('status'))
        <div role="status" class="mt-5 flex gap-2.5 rounded-xl border border-[#1A4731]/15 dark:border-[#8FD3AC]/20 bg-[#E8F0EA] dark:bg-[#1E3428] px-4 py-3 text-sm text-[#1A4731] dark:text-[#8FD3AC]">
            <svg class="mt-0.5 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
            <x-t :en="session('status')['en']" :id="session('status')['id']" />
        </div>
    @endif

    <div class="mt-5 space-y-5">
        @yield('page')
    </div>
@endsection
