@extends('errors.layout')

@section('icon', '🗺️')
@section('code', '404')

@section('title')
    <span data-en="Page Not Found" data-id="Halaman Tidak Ditemukan">Halaman Tidak Ditemukan</span>
@endsection

@section('description')
    <span data-en="The page you are looking for does not exist or has been moved."
          data-id="Halaman yang Anda cari tidak ada atau telah dipindahkan.">Halaman yang Anda cari tidak ada atau telah dipindahkan.</span>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary" data-en="← Back to Home" data-id="← Kembali ke Beranda">← Kembali ke Beranda</a>
    <a href="{{ url('/chat') }}" class="btn btn-secondary" data-en="Go to Chat" data-id="Tanya Sari">Tanya Sari</a>
@endsection
