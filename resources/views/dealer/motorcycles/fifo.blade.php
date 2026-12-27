@extends('dealer.layouts.app')

@section('title', 'FIFO / Usia Stok - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Unit motor yang masih berada di stok, dari tanggal kedatangan terlama</p>
            <h1 class="mt-1 text-2xl font-bold">FIFO / Usia Stok</h1>
        </div>
        <a href="{{ route('motorcycle-stock-summary') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-white">
            Ringkasan Stok
        </a>
    </div>

    <div class="mt-5 rounded-xl border border-orange-100 bg-orange-50 px-4 py-3 text-sm text-orange-800">
        Urutan dimulai dari unit dengan tanggal kedatangan paling lama. Unit yang belum memiliki tanggal kedatangan tercatat ditampilkan paling akhir.
        Jumlah unit aktif pada hasil ini: <strong>{{ number_format($motorcycles->total()) }}</strong>.
    </div>

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm md:grid-cols-7" method="GET" action="{{ route('motorcycle-fifo') }}">
        <label class="text-xs font-semibold text-slate-500">Brand
            <select class="mt-1 h-10 w-full rounded border px-2" name="brand">
                <option value="">Semua Brand</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-500">Model
            <select class="mt-1 h-10 w-full rounded border px-2" name="model">
                <option value="">Semua Model</option>
                @foreach ($models as $model)
                    <option value="{{ $model->id }}" @selected(request('model') == $model->id)>{{ $model->brand->name }} {{ $model->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-500">Varian
            <select class="mt-1 h-10 w-full rounded border px-2" name="variant">
                <option value="">Semua Varian</option>
                @foreach ($variants as $variant)
                    <option value="{{ $variant->id }}" @selected(request('variant') == $variant->id)>{{ $variant->motorcycleModel->brand->name }} {{ $variant->motorcycleModel->name }} {{ $variant->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-500">Cabang
            <select class="mt-1 h-10 w-full rounded border px-2" name="branch">
                <option value="">Semua Cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(($filters['branch'] ?? request('branch')) == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-500">Lokasi
            <select class="mt-1 h-10 w-full rounded border px-2" name="location">
                <option value="">Semua Lokasi</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->branch?->name }} - {{ $location->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-500">Status Stok
            <select class="mt-1 h-10 w-full rounded border px-2" name="status">
                <option value="">Tersedia & Dipesan</option>
                <option value="available" @selected(request('status') === 'available')>Tersedia</option>
                <option value="reserved" @selected(request('status') === 'reserved')>Dipesan</option>
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button class="h-10 flex-1 rounded bg-slate-900 text-sm font-semibold text-white">Filter</button>
            <a class="h-10 rounded border px-3 py-2 text-sm" href="{{ route('motorcycle-fifo') }}">Reset</a>
        </div>
    </form>

    <form class="mt-4 flex justify-end" method="GET" action="{{ route('motorcycle-fifo') }}">
        @foreach ($filters as $name => $value)
            @if ($value !== null && $value !== '')
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <label class="flex items-center gap-2 text-sm text-slate-600">
            Jumlah per halaman
            <select class="h-10 rounded-lg border px-3" name="per_page" onchange="this.form.submit()" aria-label="Jumlah data per halaman">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
    </form>

    <section class="mt-5 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="p-4">Unit / Model</th>
                        <th class="p-4">Tanggal Datang</th>
                        <th class="p-4 text-right">Lama di Stok</th>
                        <th class="p-4">Cabang / Lokasi</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($motorcycles as $motorcycle)
                        <tr class="border-t border-slate-100">
                            <td class="p-4">
                                <p class="font-semibold text-slate-800">{{ $motorcycle->motorcycleModel->brand->name }} {{ $motorcycle->motorcycleModel->name }} {{ $motorcycle->motorcycleVariant?->name }} {{ $motorcycle->production_year ?: 'Tahun tidak tercatat' }}</p>
                                <p class="mt-1 text-xs text-slate-500">Kode unit: {{ $motorcycle->stock_code }}</p>
                                <p class="text-xs text-slate-500">No. rangka: {{ $motorcycle->chassis_number }}</p>
                            </td>
                            <td class="p-4 text-slate-600">{{ $motorcycle->arrival_date?->format('d M Y') ?? 'Tidak tercatat' }}</td>
                            <td class="p-4 text-right font-semibold text-slate-700">
                                @if (! $motorcycle->arrival_date)
                                    <span class="text-xs font-medium text-amber-700">Tidak diketahui</span>
                                @elseif ($motorcycle->arrival_date->isFuture())
                                    <span class="text-xs font-medium text-slate-500">Tanggal mendatang</span>
                                @else
                                    {{ number_format($motorcycle->arrival_date->diffInDays(today())) }} hari
                                @endif
                            </td>
                            <td class="p-4 text-slate-600">
                                <p>{{ $motorcycle->location?->branch?->name ?? 'Belum dipetakan' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $motorcycle->location?->name ?? 'Lokasi tidak tercatat' }}</p>
                            </td>
                            <td class="p-4">
                                <span class="{{ $motorcycle->stock_status === 'available' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-700' }} rounded-full px-2.5 py-1 text-xs font-semibold">
                                    {{ $motorcycle->stock_status === 'available' ? 'Tersedia' : 'Dipesan' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <a href="{{ route('motorcycles.show', $motorcycle) }}" class="inline-flex rounded-lg border border-orange-200 px-3 py-2 text-xs font-semibold text-orange-600 hover:bg-orange-50">
                                    Lihat Unit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400">Tidak ada unit tersedia atau dipesan sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-4">{{ $motorcycles->links() }}</div>
@endsection
