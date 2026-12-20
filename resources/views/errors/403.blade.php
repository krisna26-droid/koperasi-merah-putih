@extends('errors.layout')
@section('code', '403')
@section('title', 'Akses ditolak')
@section('message')
{{ $exception->getMessage() ?: "Akun Anda tidak memiliki izin untuk membuka halaman ini." }}
@endsection
