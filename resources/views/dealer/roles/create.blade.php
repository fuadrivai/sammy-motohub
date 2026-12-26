<div>
    <!-- The biggest battle is the war against ignorance. - Mustafa Kemal Atatürk -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Role Baru - Sammy MotoHub')

@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-500">Buat role sesuai tanggung jawab pengguna</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Tambah Role</h1>
    </div>

    @include('dealer.roles._form', [
        'action' => route('roles.store'),
        'submitLabel' => 'Simpan Role',
    ])
@endsection
