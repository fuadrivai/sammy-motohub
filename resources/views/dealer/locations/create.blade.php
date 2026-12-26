@extends('dealer.layouts.app')

@section('title', 'Tambah Lokasi - Sammy MotoHub')

@section('content')
    <div><p class="text-sm text-slate-500">Master Lokasi</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Tambah Lokasi</h1></div>
    @include('dealer.locations.form')
@endsection
