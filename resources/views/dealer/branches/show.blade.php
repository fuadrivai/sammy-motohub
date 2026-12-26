@extends('dealer.layouts.app')

@section('title', $branch->name.' - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Master Cabang</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $branch->name }}</h1>
        </div>
        <div class="flex gap-2">
            <a class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600" href="{{ route('branches.index') }}">Kembali</a>
            <a class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white" href="{{ route('branches.edit', $branch) }}">Edit</a>
        </div>
    </div>

    <section class="mt-6 max-w-3xl rounded-xl border border-slate-100 bg-white p-6 shadow-sm">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div><dt class="text-xs uppercase tracking-wide text-slate-400">Kode Cabang</dt><dd class="mt-1 font-semibold">{{ $branch->code }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-slate-400">Status</dt><dd class="mt-1 font-semibold">{{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs uppercase tracking-wide text-slate-400">Nama Cabang</dt><dd class="mt-1 font-semibold">{{ $branch->name }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs uppercase tracking-wide text-slate-400">Alamat</dt><dd class="mt-1">{{ $branch->address ?: '-' }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-slate-400">Jumlah Lokasi</dt><dd class="mt-1 font-semibold">{{ $branch->locations_count }}</dd></div>
        </dl>

        <form class="mt-8 border-t border-slate-100 pt-5" method="POST" action="{{ route('branches.destroy', $branch) }}" onsubmit="return confirm('Hapus cabang ini?')">
            @csrf
            @method('DELETE')
            <button class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50" type="submit">Hapus Cabang</button>
        </form>
    </section>
@endsection
