@extends('dealer.layouts.app')

@section('title', 'Buat Transfer Stok - Sammy MotoHub')

@section('content')
    <h1 class="text-2xl font-bold">Buat Transfer Stok</h1>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form class="mt-6 min-h-[calc(100vh-11rem)] w-full rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8" method="POST" action="{{ route('stock-transfers.store') }}">
        @csrf
        <div class="grid gap-5 md:grid-cols-2">
            <label class="text-sm font-semibold">Lokasi Asal
                <select id="from-location" class="mt-2 h-11 w-full rounded-lg border px-3" name="from_location_id" required>
                    <option value="">Pilih lokasi asal</option>
                    @foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->branch?->name }} - {{ $location->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">Lokasi Tujuan
                <select class="mt-2 h-11 w-full rounded-lg border px-3" name="to_location_id" required>
                    <option value="">Pilih lokasi tujuan</option>
                    @foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->branch?->name }} - {{ $location->name }}</option>@endforeach
                </select>
            </label>
        </div>

        <div class="mt-6">
            <div class="flex items-center justify-between"><p class="text-sm font-semibold">Unit dari lokasi asal</p><span id="unit-count" class="text-xs text-slate-400">0 dipilih</span></div>
            <div id="available-units" class="mt-3 grid max-h-72 gap-2 overflow-y-auto rounded-lg border p-3 md:grid-cols-2">
                <p class="col-span-full py-6 text-center text-sm text-slate-400">Pilih lokasi asal untuk memuat unit tersedia.</p>
            </div>
        </div>

        <label class="mt-6 block text-sm font-semibold">Catatan<textarea class="mt-2 w-full rounded-lg border p-3" name="notes">{{ old('notes') }}</textarea></label>
        <div class="mt-6 flex gap-3"><button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan Draft</button><a class="rounded-lg border px-4 py-2.5 text-sm font-semibold" href="{{ route('stock-transfers.index') }}">Batal</a></div>
    </form>

    <script>
        const fromLocation = document.getElementById('from-location');
        const unitsContainer = document.getElementById('available-units');
        const unitCount = document.getElementById('unit-count');

        const updateCount = () => unitCount.textContent = unitsContainer.querySelectorAll('input:checked').length + ' dipilih';

        fromLocation.addEventListener('change', async () => {
            unitsContainer.innerHTML = '<p class="col-span-full py-6 text-center text-sm text-slate-400">Memuat unit...</p>';
            if (! fromLocation.value) {
                unitsContainer.innerHTML = '<p class="col-span-full py-6 text-center text-sm text-slate-400">Pilih lokasi asal untuk memuat unit tersedia.</p>';
                updateCount();
                return;
            }
            const response = await fetch('{{ route('stock-transfers.available-units') }}?location_id=' + encodeURIComponent(fromLocation.value));
            const units = await response.json();
            unitsContainer.innerHTML = units.length ? units.map((unit) => `
                <label class="flex items-center gap-3 rounded-lg border p-3 text-sm">
                    <input type="checkbox" name="motorcycle_ids[]" value="${unit.id}" class="h-4 w-4">
                    <span>${unit.label}</span>
                </label>`).join('') : '<p class="col-span-full py-6 text-center text-sm text-slate-400">Tidak ada unit tersedia di lokasi ini.</p>';
            unitsContainer.querySelectorAll('input').forEach((input) => input.addEventListener('change', updateCount));
            updateCount();
        });
        unitsContainer.addEventListener('change', updateCount);
    </script>
@endsection
