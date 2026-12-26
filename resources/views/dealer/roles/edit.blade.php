<div>
    <!-- Well begun is half done. - Aristotle -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Atur Role - Sammy MotoHub')

@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-500">Nama dan permission dapat diperbarui; cakupan tetap untuk menjaga batas data</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Atur Role: {{ $role->name }}</h1>
    </div>

    @include('dealer.roles._form', [
        'action' => route('roles.update', $role),
        'submitLabel' => 'Simpan Perubahan',
    ])
@endsection
