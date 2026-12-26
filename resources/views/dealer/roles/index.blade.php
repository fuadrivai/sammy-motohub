<div>
    <!-- I have not failed. I've just found 10,000 ways that won't work. - Thomas Edison -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Role & Permission - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Atur cakupan akses dan izin untuk setiap role</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Role & Permission</h1>
        </div>
        <a href="{{ route('roles.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">+ Role Baru</a>
    </div>

    @if (session('success'))
        <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="mt-6 grid gap-4">
        @foreach ($roles as $role)
            <article class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-slate-900">{{ $role->name }}</h2>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $role->is_system ? 'bg-blue-50 text-blue-700' : 'bg-violet-50 text-violet-700' }}">
                                {{ $role->is_system ? 'Role sistem' : 'Role kustom' }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">Cakupan: {{ $scopes[$role->scope] ?? $role->scope }} · {{ $role->users_count }} pengguna</p>
                    </div>
                    <div class="flex gap-2">
                        @if ($role->slug !== 'superadmin')
                            <a href="{{ route('roles.edit', $role) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Atur akses</a>
                        @endif
                        @if (! $role->is_system)
                            <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Hapus role ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($role->permissions->groupBy('module') as $module => $permissions)
                        <div class="rounded-lg bg-slate-50 p-3">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $module }}</h3>
                            <ul class="mt-2 space-y-1">
                                @foreach ($permissions as $permission)
                                    <li class="text-sm text-slate-700">{{ $permission->name }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada permission yang ditetapkan.</p>
                    @endforelse
                </div>
            </article>
        @endforeach
    </section>
@endsection
