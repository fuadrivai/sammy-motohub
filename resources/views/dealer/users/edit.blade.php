@extends('dealer.layouts.app')

@section('title', 'Edit Pengguna - Sammy MotoHub')

@section('content')
    <div>
        <p class="text-sm text-slate-500">Perbarui akun dan hak akses</p>
        <h1 class="mt-1 text-2xl font-bold">Edit Pengguna</h1>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="mt-6 min-h-[calc(100vh-11rem)] w-full rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8">
        @include('dealer.users._form', [
            'user' => $user,
            'roleOptions' => $roleOptions,
            'branches' => $branches,
            'action' => route('users.update', $user),
            'submitLabel' => 'Simpan Perubahan',
        ])
    </div>
@endsection
