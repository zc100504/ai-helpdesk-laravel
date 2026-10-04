@extends('errors.layout')

@section('icon', '🔒')
@section('code', '403')

@section('title')
    <span data-en="Access Denied" data-id="Akses Ditolak">Akses Ditolak</span>
@endsection

@section('description')
    <span data-en="You do not have permission to view this page."
          data-id="Anda tidak memiliki izin untuk mengakses halaman ini.">Anda tidak memiliki izin untuk mengakses halaman ini.</span>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary" data-back data-en="← Back" data-id="← Kembali">← Kembali</a>
@endsection
