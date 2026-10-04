@extends('errors.layout')

@section('icon', '⚙️')
@section('code', '500')

@section('title')
    <span data-en="Something Went Wrong" data-id="Terjadi Kesalahan">Terjadi Kesalahan</span>
@endsection

@section('description')
    <span data-en="Our server encountered an error. Please try again in a few moments."
          data-id="Server kami mengalami gangguan. Silakan coba lagi dalam beberapa saat.">Server kami mengalami gangguan. Silakan coba lagi dalam beberapa saat.</span>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary" data-back data-en="Try Again" data-id="Coba Lagi">Coba Lagi</a>
    <a href="{{ url('/') }}" class="btn btn-secondary" data-en="← Back to Home" data-id="← Kembali ke Beranda">← Kembali ke Beranda</a>
@endsection

@section('note')
    <span data-en="If this keeps happening, please contact the village office."
          data-id="Jika masalah berlanjut, hubungi kantor desa.">Jika masalah berlanjut, hubungi kantor desa.</span>
@endsection
