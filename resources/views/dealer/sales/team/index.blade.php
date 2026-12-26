<div>
    <!-- The biggest battle is the war against ignorance. - Mustafa Kemal Atatürk -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Tim Sales - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Roster dan penempatan sales</p>
            <h1 class="mt-1 text-2xl font-bold">Tim Sales</h1>
        </div>
        <div class="flex flex-wrap gap-3">
            @if (auth()->user()->hasPermission('users.manage'))
            <a href="{{ route('users.index', ['role' => 'sales']) }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold">Kelola akun Sales</a>
            @endif
            @if (auth()->user()->hasPermission('sales.ranking.view'))
            <a href="{{ route('sales-ranking.index') }}" class="rounded-lg border border-orange-200 px-4 py-2.5 text-sm font-semibold text-orange-600">Lihat Peringkat</a>
            @endif
        </div>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm">
            <div class="border-b p-5">
                <h2 class="font-bold">Sales Terdaftar</h2>
                <p class="mt-1 text-sm text-slate-500">Akun dan role dikelola terpusat di halaman User & Role.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                        <tr><th class="p-4">Nama</th><th class="p-4">Email</th><th class="p-4">Cabang</th><th class="p-4">Status</th><th class="p-4">Akun</th></tr>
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
                                <td class="p-4"><a class="font-semibold text-orange-600 underline" href="{{ route('users.edit', $salesPerson) }}">Kelola akun</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-10 text-center text-slate-400">Belum ada akun sales.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $salesPeople->links() }}</div>
    </section>
@endsection
