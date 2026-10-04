@extends('errors.layout')

@section('icon', '🚦')
@section('code', '429')

@section('title')
    <span data-en="Too Many Requests" data-id="Terlalu Banyak Permintaan">Terlalu Banyak Permintaan</span>
@endsection

@section('description')
    <span data-en="You have made too many requests. Please wait a moment before trying again."
          data-id="Anda telah membuat terlalu banyak permintaan. Silakan tunggu sebentar.">Anda telah membuat terlalu banyak permintaan. Silakan tunggu sebentar.</span>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary" data-back data-en="← Back" data-id="← Kembali">← Kembali</a>
@endsection
