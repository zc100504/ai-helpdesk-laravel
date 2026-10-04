@extends('errors.layout')

{{-- 419 = CSRF token expired on a POST. Reloading would re-POST the same
     stale token, so "Refresh" re-opens the referring page (fresh token). --}}
@php
    $referer = request()->headers->get('referer');
    $refresh = $referer && parse_url($referer, PHP_URL_HOST) === request()->getHost()
        ? $referer
        : url('/');
@endphp

@section('icon', '⏱️')
@section('code', '419')

@section('title')
    <span data-en="Session Expired" data-id="Sesi Habis">Sesi Habis</span>
@endsection

@section('description')
    <span data-en="Your session has expired. Please refresh and try again."
          data-id="Sesi Anda telah berakhir. Silakan refresh dan coba lagi.">Sesi Anda telah berakhir. Silakan refresh dan coba lagi.</span>
@endsection

@section('actions')
    <a href="{{ $refresh }}" class="btn btn-primary" data-en="Refresh Page" data-id="Muat Ulang Halaman">Muat Ulang Halaman</a>
    <a href="{{ url('/login') }}" class="btn btn-secondary" data-en="← Back to Login" data-id="← Kembali ke Login">← Kembali ke Login</a>
@endsection
