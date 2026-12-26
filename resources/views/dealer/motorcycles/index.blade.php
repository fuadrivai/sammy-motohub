@extends('dealer.layouts.app')

@section('title', 'Inventori Motor - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Unit fisik dan lokasi aktif</p><h1 class="mt-1 text-2xl font-bold">Inventori Motor</h1></div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('motorcycle-buybacks.create') }}" class="rounded-lg border border-orange-200 px-4 py-2.5 text-sm font-semibold text-orange-600">Motor Masuk Kembali</a>
            <a href="{{ route('motorcycles.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Tambah Unit</a>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Unit</p><p class="mt-2 text-3xl font-bold">{{ number_format($summary['total']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tersedia</p><p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($summary['available']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dipesan</p><p class="mt-2 text-3xl font-bold text-orange-500">{{ number_format($summary['reserved']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Cabang Terisi</p><p class="mt-2 text-3xl font-bold">{{ number_format($summary['branches']) }}</p></div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Lokasi Terisi</p><p class="mt-2 text-3xl font-bold">{{ number_format($summary['locations']) }}</p></div>
    </div>

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm md:grid-cols-7" method="GET" action="{{ route('motorcycles.index') }}">
        <label class="text-xs font-semibold text-slate-500">Brand<select class="mt-1 h-10 w-full rounded border px-2" name="brand"><option value="">Semua Brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Model<select class="mt-1 h-10 w-full rounded border px-2" name="model"><option value="">Semua Model</option>@foreach($models as $model)<option value="{{ $model->id }}" @selected(request('model') == $model->id)>{{ $model->brand->name }} {{ $model->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Variant<select class="mt-1 h-10 w-full rounded border px-2" name="variant"><option value="">Semua Variant</option>@foreach($variants as $variant)<option value="{{ $variant->id }}" @selected(request('variant') == $variant->id)>{{ $variant->motorcycleModel->brand->name }} {{ $variant->motorcycleModel->name }} {{ $variant->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Cabang<select class="mt-1 h-10 w-full rounded border px-2" name="branch"><option value="">Semua Cabang</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(($filters['branch'] ?? request('branch')) == $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-slate-500">Lokasi<select class="mt-1 h-10 w-full rounded border px-2" name="location"><option value="">Semua Lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->branch?->name }} - {{ $location->name }}</option>@endforeach</select></label>
        <div class="flex items-end gap-2"><button class="h-10 flex-1 rounded bg-slate-900 text-sm font-semibold text-white">Filter</button><a class="h-10 rounded border px-3 py-2 text-sm" href="{{ route('motorcycles.index') }}">Reset</a></div>
    </form>

    <form class="mt-4 flex justify-end" method="GET" action="{{ route('motorcycles.index') }}">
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

    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @forelse ($motorcycles as $motorcycle)
            @php($primaryImage = $motorcycle->images->firstWhere('is_primary', true) ?? $motorcycle->images->first())
            <article class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
                <a href="{{ route('motorcycles.show', $motorcycle) }}" class="block aspect-[4/3] overflow-hidden bg-slate-100">
                    @if ($primaryImage)
                        <img class="h-full w-full object-cover transition duration-300 hover:scale-105" src="{{ asset('storage/'.$primaryImage->path) }}" alt="{{ $motorcycle->motorcycleModel->name }}">
                    @else
                        <img class="h-full w-full object-cover" src="{{ asset('images/motorcycle-placeholder.svg') }}" alt="Ilustrasi motor; foto belum diunggah">
                    @endif
                </a>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-orange-500">{{ $motorcycle->motorcycleModel->brand->name }}</p>
                            <h2 class="mt-1 text-lg font-bold">{{ $motorcycle->motorcycleModel->name }} {{ $motorcycle->motorcycleVariant?->name }}</h2>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-600">{{ $motorcycle->stock_status }}</span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-500">
                        <div><span class="block text-slate-400">Tahun</span><strong class="text-slate-700">{{ $motorcycle->production_year ?: '-' }}</strong></div>
                        <div><span class="block text-slate-400">Kode Unit</span><strong class="text-slate-700">{{ $motorcycle->stock_code }}</strong></div>
                        <div class="col-span-2"><span class="block text-slate-400">Cabang</span><strong class="text-slate-700">{{ $motorcycle->location?->branch?->name ?? '-' }}</strong></div>
                    </div>
                    <a href="{{ route('motorcycles.show', $motorcycle) }}" class="mt-4 block rounded-lg border border-orange-200 py-2 text-center text-sm font-semibold text-orange-600 hover:bg-orange-50">Lihat Detail</a>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-xl bg-white p-10 text-center text-slate-400">Belum ada unit sesuai filter.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $motorcycles->links() }}</div>
@endsection
