@extends('dealer.layouts.app')

@section('title', 'Motor Masuk Kembali - Sammy MotoHub')

@section('content')
    <div class="w-full">
        <p class="text-sm text-slate-500">Pencarian berdasarkan identitas kendaraan</p>
        <h1 class="mt-1 text-2xl font-bold">Motor Masuk Kembali</h1>
        <p class="mt-2 text-sm text-slate-600">Masukkan nomor mesin dan nomor rangka. Jika unit pernah terjual, sistem akan mengaktifkan kembali data unit yang sama tanpa membuat duplikat.</p>

        <form class="mt-6 grid gap-4 rounded-xl bg-white p-5 shadow-sm md:grid-cols-2" method="POST" action="{{ route('motorcycle-buybacks.lookup') }}">
            @csrf
            <label class="text-sm font-semibold text-slate-700">
                Nomor Mesin
                <input class="mt-1 h-11 w-full rounded-lg border border-slate-300 px-3 font-normal" name="engine_number" value="{{ old('engine_number', $search['engine_number'] ?? '') }}" required>
                @error('engine_number')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-sm font-semibold text-slate-700">
                Nomor Rangka
                <input class="mt-1 h-11 w-full rounded-lg border border-slate-300 px-3 font-normal" name="chassis_number" value="{{ old('chassis_number', $search['chassis_number'] ?? '') }}" required>
                @error('chassis_number')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
            </label>
            <div class="flex flex-wrap gap-3 md:col-span-2">
                <button class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white">Cari Riwayat Kendaraan</button>
                <a class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700" href="{{ route('motorcycles.index') }}">Kembali ke Inventori</a>
            </div>
        </form>

        @if ($matchStatus === 'conflict')
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <h2 class="font-semibold">Identitas kendaraan perlu diperiksa</h2>
                <p class="mt-1">Nomor mesin dan nomor rangka mengarah ke data unit yang berbeda. Periksa kembali nomor yang dimasukkan sebelum melanjutkan.</p>
            </div>
        @elseif ($matchStatus === 'not_found')
            <div class="mt-5 rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">Riwayat kendaraan tidak ditemukan</h2>
                <p class="mt-1 text-sm text-slate-600">Jika nomor sudah benar dan motor baru dibeli dealer, daftarkan sebagai unit inventori baru.</p>
                <a class="mt-4 inline-flex rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white" href="{{ route('motorcycles.create', $search ?? []) }}">Daftarkan Unit Baru</a>
            </div>
        @elseif ($matchStatus === 'active')
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-800">
                <h2 class="font-semibold">Unit ini masih tercatat aktif</h2>
                <p class="mt-1">Motor tidak dapat diproses sebagai motor masuk kembali selama masih tersedia, dipesan, atau berada dalam inventori.</p>
            </div>
        @elseif ($matchStatus === 'sold' && $motorcycle)
            <div class="mt-5 grid gap-5 xl:grid-cols-2">
                <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Unit cocok dan pernah terjual</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-900">{{ $motorcycle->motorcycleModel->brand->name }} {{ $motorcycle->motorcycleModel->name }} {{ $motorcycle->motorcycleVariant?->name }}</h2>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-emerald-700">{{ $motorcycle->stock_code }}</span>
                    </div>
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="text-slate-500">Nomor Mesin</dt><dd class="font-semibold">{{ $motorcycle->engine_number }}</dd></div>
                        <div><dt class="text-slate-500">Nomor Rangka</dt><dd class="font-semibold">{{ $motorcycle->chassis_number }}</dd></div>
                        <div><dt class="text-slate-500">Penjualan terakhir</dt><dd class="font-semibold">{{ $salesOrders->first()?->so_number ?? 'Tidak ada catatan penjualan' }}</dd></div>
                        <div><dt class="text-slate-500">Cabang penjualan</dt><dd class="font-semibold">{{ $salesOrders->first()?->branch?->name ?? '-' }}</dd></div>
                    </dl>
                </section>

                <section class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold">Riwayat Akuisisi</h2>
                    <div class="mt-3 space-y-3">
                        @foreach ($acquisitions as $acquisition)
                            <div class="flex flex-wrap justify-between gap-2 border-b border-slate-100 pb-3 text-sm last:border-0 last:pb-0">
                                <div>
                                    <p class="font-semibold">{{ ucfirst($acquisition->acquisition_type) }} · {{ $acquisition->acquired_at->format('d M Y') }}</p>
                                    <p class="text-slate-500">{{ $acquisition->location?->branch?->name ?? '-' }} · {{ $acquisition->location?->name ?? 'Lokasi tidak tersedia' }}</p>
                                </div>
                                <span class="font-medium">{{ $acquisition->purchase_cost !== null ? 'Rp '.number_format((float) $acquisition->purchase_cost, 0, ',', '.') : '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            @if ($salesOrders->isNotEmpty())
                <section class="mt-5 rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold">Riwayat Penjualan</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($salesOrders as $salesOrder)
                            <div class="rounded-lg border border-slate-200 p-4 text-sm">
                                <p class="font-semibold">{{ $salesOrder->so_number }} · {{ $salesOrder->status }}</p>
                                <p class="mt-1 text-slate-500">{{ $salesOrder->customer?->name ?? 'Pelanggan' }} · {{ $salesOrder->branch?->name ?? '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <form class="mt-5 rounded-xl bg-white p-5 shadow-sm" method="POST" action="{{ route('motorcycle-buybacks.store') }}">
                @csrf
                <input type="hidden" name="engine_number" value="{{ $motorcycle->engine_number }}">
                <input type="hidden" name="chassis_number" value="{{ $motorcycle->chassis_number }}">
                <h2 class="text-lg font-semibold">Catat Pembelian Kembali</h2>
                <p class="mt-1 text-sm text-slate-600">Unit akan aktif kembali sebagai motor bekas. Data Sales Order lama tetap tersimpan.</p>

                <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <label class="text-sm font-semibold text-slate-700">
                        Tanggal Masuk
                        <input class="mt-1 h-11 w-full rounded-lg border border-slate-300 px-3 font-normal" type="date" name="acquired_at" value="{{ old('acquired_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        @error('acquired_at')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="text-sm font-semibold text-slate-700">
                        Harga Beli Kembali
                        <input class="mt-1 h-11 w-full rounded-lg border border-slate-300 px-3 font-normal" type="number" name="purchase_cost" min="0" step="0.01" value="{{ old('purchase_cost') }}" required>
                        @error('purchase_cost')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="text-sm font-semibold text-slate-700">
                        Kondisi
                        <input class="mt-1 h-11 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 font-normal" value="Bekas" readonly>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">
                        Lokasi Inventori
                        <select class="mt-1 h-11 w-full rounded-lg border border-slate-300 bg-white px-3 font-normal" name="current_location_id" required>
                            <option value="">Pilih lokasi</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected(old('current_location_id') == $location->id)>{{ $location->branch->name }} · {{ $location->name }}</option>
                            @endforeach
                        </select>
                        @error('current_location_id')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="text-sm font-semibold text-slate-700">
                        Nama Penjual (opsional)
                        <input class="mt-1 h-11 w-full rounded-lg border border-slate-300 px-3 font-normal" name="seller_name" value="{{ old('seller_name') }}">
                        @error('seller_name')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="text-sm font-semibold text-slate-700 md:col-span-2 xl:col-span-3">
                        Catatan (opsional)
                        <textarea class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" name="notes" rows="3">{{ old('notes') }}</textarea>
                        @error('notes')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <button class="rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white">Simpan Motor Masuk Kembali</button>
                    <a class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700" href="{{ route('motorcycles.index') }}">Batal</a>
                </div>
            </form>
        @endif
    </div>
@endsection
