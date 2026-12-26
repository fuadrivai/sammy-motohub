<div>
    <!-- The biggest battle is the war against ignorance. - Mustafa Kemal Atatürk -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Tim Sales - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Akun, cabang, dan akses tim</p>
            <h1 class="mt-1 text-2xl font-bold">Tim Sales</h1>
        </div>
        <a href="{{ route('sales-ranking.index') }}" class="rounded-lg border border-orange-200 px-4 py-2.5 text-sm font-semibold text-orange-600">Lihat Peringkat</a>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <section class="overflow-hidden rounded-xl bg-white shadow-sm">
            <div class="border-b p-5">
                <h2 class="font-bold">Sales Terdaftar</h2>
                <p class="mt-1 text-sm text-slate-500">Akun nonaktif tetap terlihat untuk menjaga atribusi penjualan historis.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                        <tr><th class="p-4">Nama</th><th class="p-4">Email</th><th class="p-4">Cabang</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($salesPeople as $salesPerson)
                            <tr class="border-t">
                                <td class="p-4 font-semibold">{{ $salesPerson->name }}</td>
                                <td class="p-4">{{ $salesPerson->email }}</td>
                                <td class="p-4">{{ $salesPerson->branch?->name ?? '-' }}</td>
                                <td class="p-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $salesPerson->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $salesPerson->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <form method="POST" action="{{ route('sales-team.toggle', $salesPerson) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded border px-3 py-1.5 text-xs font-semibold {{ $salesPerson->is_active ? 'border-red-200 text-red-600' : 'border-emerald-200 text-emerald-700' }}">
                                            {{ $salesPerson->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-10 text-center text-slate-400">Belum ada akun sales.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $salesPeople->links() }}</div>
        </section>

        <section class="h-fit rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Buat Akun Sales</h2>
            <form class="mt-4 grid gap-4" method="POST" action="{{ route('sales-team.store') }}">
                @csrf
                <label class="text-sm font-semibold">Nama
                    <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="name" value="{{ old('name') }}" required>
                </label>
                <label class="text-sm font-semibold">Email
                    <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="email" name="email" value="{{ old('email') }}" required>
                </label>
                <label class="text-sm font-semibold">Cabang
                    <select class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="branch_id" required>
                        <option value="">Pilih cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold">Password awal
                    <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="password" name="password" required>
                </label>
                <label class="text-sm font-semibold">Konfirmasi password
                    <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="password" name="password_confirmation" required>
                </label>
                <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">Buat akun</button>
            </form>
        </section>
    </div>
@endsection
