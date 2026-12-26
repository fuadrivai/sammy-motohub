@extends('dealer.layouts.app')

@section('title', 'Master Cabang - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Data master lokasi operasional</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Cabang</h1>
        </div>
        <a href="{{ route('branches.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-600">+ Tambah Cabang</a>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-400">
                    <tr><th class="px-5 py-3 font-semibold">Kode</th><th class="px-5 py-3 font-semibold">Nama Cabang</th><th class="px-5 py-3 font-semibold">Alamat</th><th class="px-5 py-3 font-semibold">Lokasi</th><th class="px-5 py-3 font-semibold">Status</th><th class="px-5 py-3 font-semibold">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($branches as $branch)
                        <tr class="border-t border-slate-100">
                            <td class="px-5 py-4 font-semibold text-orange-600">{{ $branch->code }}</td>
                            <td class="px-5 py-4">{{ $branch->name }}</td>
                            <td class="max-w-xs truncate px-5 py-4 text-slate-500">{{ $branch->address ?: '-' }}</td>
                            <td class="px-5 py-4">{{ $branch->locations_count }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex gap-3">
                                    <a class="font-medium text-blue-600" href="{{ route('branches.show', $branch) }}">Detail</a>
                                    <a class="font-medium text-orange-600" href="{{ route('branches.edit', $branch) }}">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada data cabang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($branches->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $branches->links() }}</div>
        @endif
    </section>
@endsection
