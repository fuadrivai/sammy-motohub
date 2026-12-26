@extends('dealer.layouts.app')

@section('title', 'Ringkasan Stok - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Laporan stok teragregasi</p>
            <h1 class="mt-1 text-2xl font-bold">Ringkasan Stok</h1>
        </div>
        <a href="{{ route('motorcycles.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600">Lihat Unit Inventori</a>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Unit</p><p class="mt-2 text-3xl font-bold">{{ number_format($summary['total']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tersedia</p><p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($summary['available']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dipesan</p><p class="mt-2 text-3xl font-bold text-orange-500">{{ number_format($summary['reserved']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Cabang Terisi</p><p class="mt-2 text-3xl font-bold">{{ number_format($summary['branches']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Lokasi Terisi</p><p class="mt-2 text-3xl font-bold">{{ number_format($summary['locations']) }}</p></div>
    </div>

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm md:grid-cols-6" method="GET" action="{{ route('motorcycle-stock-summary') }}">
        <label class="text-xs font-semibold text-slate-500">Brand<select class="mt-1 h-10 w-full rounded border px-2" name="brand"><option value="">Semua Brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(($filters['brand'] ?? request('brand')) == $brand->id)>{{ $brand->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Model<select class="mt-1 h-10 w-full rounded border px-2" name="model"><option value="">Semua Model</option>@foreach($models as $model)<option value="{{ $model->id }}" @selected(($filters['model'] ?? request('model')) == $model->id)>{{ $model->brand->name }} {{ $model->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Variant<select class="mt-1 h-10 w-full rounded border px-2" name="variant"><option value="">Semua Variant</option>@foreach($variants as $variant)<option value="{{ $variant->id }}" @selected(($filters['variant'] ?? request('variant')) == $variant->id)>{{ $variant->motorcycleModel->brand->name }} {{ $variant->motorcycleModel->name }} {{ $variant->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Cabang<select class="mt-1 h-10 w-full rounded border px-2" name="branch"><option value="">Semua Cabang</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(($filters['branch'] ?? request('branch')) == $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Lokasi<select class="mt-1 h-10 w-full rounded border px-2" name="location"><option value="">Semua Lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(($filters['location'] ?? request('location')) == $location->id)>{{ $location->branch?->name }} - {{ $location->name }}</option>@endforeach</select></label>
        <div class="flex items-end gap-2"><button class="h-10 flex-1 rounded bg-slate-900 text-sm font-semibold text-white">Filter</button><a class="h-10 rounded border px-3 py-2 text-sm" href="{{ route('motorcycle-stock-summary') }}">Reset</a></div>
    </form>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="p-4">Brand</th>
                        <th class="p-4">Model</th>
                        <th class="p-4">Variant</th>
                        <th class="p-4">Cabang</th>
                        <th class="p-4 text-right">Total</th>
                        <th class="p-4 text-right">Tersedia</th>
                        <th class="p-4 text-right">Dipesan</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($aggregatedStock as $row)
                        <tr class="border-t border-slate-100">
                            <td class="p-4 font-semibold text-slate-700">{{ $row['brand'] ?? '-' }}</td>
                            <td class="p-4">{{ $row['model'] ?? '-' }}</td>
                            <td class="p-4">{{ $row['variant'] ?? '-' }}</td>
                            <td class="p-4">{{ $row['branch'] ?? 'Belum dipetakan' }}</td>
                            <td class="p-4 text-right font-bold">{{ number_format((int) ($row['total'] ?? 0)) }}</td>
                            <td class="p-4 text-right text-emerald-600">{{ number_format((int) ($row['available'] ?? 0)) }}</td>
                            <td class="p-4 text-right text-orange-500">{{ number_format((int) ($row['reserved'] ?? 0)) }}</td>
                            <td class="p-4">
                                <a href="{{ route('motorcycles.index', array_filter(['brand' => $row['brand_id'] ?? null, 'model' => $row['model_id'] ?? null, 'variant' => $row['variant_id'] ?? null, 'branch' => $row['branch_id'] ?? null])) }}" class="inline-flex rounded-lg border border-orange-200 px-3 py-2 text-xs font-semibold text-orange-600 hover:bg-orange-50">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-8 text-center text-slate-400">Belum ada data stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
