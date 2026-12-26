@extends('dealer.layouts.app')

@section('title', $location->name.' - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Master Lokasi</p><h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $location->name }}</h1></div>
        <div class="flex gap-2"><a class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600" href="{{ route('locations.index') }}">Kembali</a><a class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white" href="{{ route('locations.edit', $location) }}">Edit</a></div>
    </div>
    <section class="mt-6 max-w-3xl rounded-xl border border-slate-100 bg-white p-6 shadow-sm">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div><dt class="text-xs uppercase tracking-wide text-slate-400">Kode</dt><dd class="mt-1 font-semibold">{{ $location->code }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-slate-400">Cabang</dt><dd class="mt-1 font-semibold">{{ $location->branch?->name }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-slate-400">Tipe</dt><dd class="mt-1 capitalize">{{ $location->type }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-slate-400">Status</dt><dd class="mt-1 font-semibold">{{ $location->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
        </dl>
        <form class="mt-8 border-t border-slate-100 pt-5" method="POST" action="{{ route('locations.destroy', $location) }}" onsubmit="return confirm('Hapus lokasi ini?')">
            @csrf @method('DELETE')
            <button class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-600" type="submit">Hapus Lokasi</button>
        </form>
    </section>
@endsection
