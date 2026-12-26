@extends('dealer.layouts.app')

@section('title', 'Tambah Cabang - Sammy MotoHub')

@section('content')
    <div>
        <p class="text-sm text-slate-500">Master Cabang</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Tambah Cabang</h1>
    </div>
    @include('dealer.branches.form')
@endsection
