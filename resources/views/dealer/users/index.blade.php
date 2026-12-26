@extends('dealer.layouts.app')

@section('title', 'User & Role - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Akun, role akses, dan penempatan cabang</p>
            <h1 class="mt-1 text-2xl font-bold">User & Role</h1>
        </div>
        <a href="{{ route('users.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">+ Pengguna Baru</a>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5" method="GET">
        <input class="h-10 rounded-lg border px-3 text-sm" name="search" value="{{ request('search') }}" placeholder="Cari nama / email">
        <select class="h-10 rounded-lg border px-3 text-sm" name="role">
            <option value="">Semua role</option>
            @foreach ($roleOptions as $role => $label)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ $label }}</option>
            @endforeach
        </select>
        @if (auth()->user()->hasGlobalRoleScope())
            <select class="h-10 rounded-lg border px-3 text-sm" name="branch_id">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        @endif
        <select class="h-10 rounded-lg border px-3 text-sm" name="status">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <button class="rounded-lg border px-4 py-2 text-sm font-semibold">Filter</button>
    </form>

    <section class="mt-5 overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                    <tr><th class="p-4">Nama</th><th class="p-4">Email</th><th class="p-4">Role</th><th class="p-4">Cabang</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr class="border-t">
                            <td class="p-4 font-semibold">{{ $user->name }}</td>
                            <td class="p-4">{{ $user->email }}</td>
                            <td class="p-4">{{ $roleOptions[$user->role] ?? $user->roleLabel() }}</td>
                            <td class="p-4">{{ $user->branch?->name ?? 'Semua cabang' }}</td>
                            <td class="p-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <a class="font-semibold text-orange-600 underline" href="{{ route('users.edit', $user) }}">Edit</a>
                                    @if (! auth()->user()->is($user))
                                        <form method="POST" action="{{ route('users.toggle', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="font-semibold underline {{ $user->is_active ? 'text-red-600' : 'text-emerald-700' }}">
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-10 text-center text-slate-400">Belum ada pengguna untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $users->links() }}</div>
    </section>
@endsection
