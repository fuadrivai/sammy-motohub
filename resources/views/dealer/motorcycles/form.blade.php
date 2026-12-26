@php($motorcycle = $motorcycle ?? new \App\Models\Motorcycle())
<form class="mt-6 min-h-[calc(100vh-11rem)] w-full rounded bg-white p-4 shadow sm:min-h-[calc(100vh-13rem)] sm:p-8" method="POST" enctype="multipart/form-data" action="{{ $motorcycle->exists ? route('motorcycles.update', $motorcycle) : route('motorcycles.store') }}">
    @csrf
    @if ($motorcycle->exists) @method('PUT') @endif
    @if ($errors->any())
        <div class="mb-5 rounded border border-red-200 bg-red-50 p-3 text-red-700">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
        @if (! $motorcycle->exists)
            <div class="mb-8">
                <div class="flex items-end justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Gambar Produk</p>
                        <p class="mt-1 text-xs text-slate-400">Gambar pertama wajib. Gambar 2–5 opsional.</p>
                    </div>
                    <span class="text-xs text-slate-400">1–5 gambar</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" data-image-slots>
                    @for ($index = 0; $index < 5; $index++)
                        <div class="image-slot" data-slot="{{ $index }}">
                            <input id="motorcycle-image-{{ $index }}" class="sr-only motorcycle-image-input" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" @if($index === 0) required @endif>
                            <label for="motorcycle-image-{{ $index }}" class="relative grid aspect-square cursor-pointer place-items-center overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 text-slate-400 transition hover:border-orange-400 hover:bg-orange-50">
                                <div class="image-placeholder flex flex-col items-center gap-2">
                                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 5v14M5 12h14"/></svg>
                                    <span class="text-xs font-semibold">{{ $index === 0 ? 'Utama *' : 'Opsional' }}</span>
                                </div>
                                <img class="image-preview hidden h-full w-full object-cover" alt="Preview gambar">
                            </label>
                            <button type="button" class="remove-image mt-2 hidden w-full rounded-lg border border-red-200 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                        </div>
                    @endfor
                </div>
            </div>
        @endif

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        <label>Kode Unit<input class="mt-1 w-full rounded border p-2" name="stock_code" value="{{ old('stock_code', $motorcycle->stock_code) }}" required></label>
        <label>Model Motor
            <select class="mt-1 w-full rounded border p-2" name="motorcycle_model_id" required>
                <option value="">Pilih model</option>
                @foreach ($models as $model)<option value="{{ $model->id }}" @selected(old('motorcycle_model_id', $motorcycle->motorcycle_model_id) == $model->id)>{{ $model->brand->name }} {{ $model->name }}</option>@endforeach
            </select>
        </label>
        <label>Variant
            <select class="mt-1 w-full rounded border p-2" name="motorcycle_variant_id">
                <option value="">Pilih variant</option>
                @foreach ($variants as $variant)<option value="{{ $variant->id }}" @selected(old('motorcycle_variant_id', $motorcycle->motorcycle_variant_id) == $variant->id)>{{ $variant->motorcycleModel->brand->name }} {{ $variant->motorcycleModel->name }} - {{ $variant->name }}</option>@endforeach
            </select>
        </label>
        <label>Warna Master
            <select class="mt-1 w-full rounded border p-2" name="motorcycle_color_id">
                <option value="">Pilih warna</option>
                @foreach ($colors as $color)<option value="{{ $color->id }}" @selected(old('motorcycle_color_id', $motorcycle->motorcycle_color_id) == $color->id)>{{ $color->name }}</option>@endforeach
            </select>
        </label>
        <label>Nomor Mesin<input class="mt-1 w-full rounded border p-2" name="engine_number" value="{{ old('engine_number', $motorcycle->engine_number) }}" required></label>
        <label>Nomor Rangka<input class="mt-1 w-full rounded border p-2" name="chassis_number" value="{{ old('chassis_number', $motorcycle->chassis_number) }}" required></label>
        <label>Tahun Produksi<input class="mt-1 w-full rounded border p-2" type="number" name="production_year" value="{{ old('production_year', $motorcycle->production_year) }}"></label>
        <label>Tanggal Barang Datang<input class="mt-1 w-full rounded border p-2" type="date" name="arrival_date" value="{{ old('arrival_date', optional($motorcycle->arrival_date)->format('Y-m-d')) }}" @if(! $motorcycle->exists) required @endif></label>
        <label>Warna Teks (opsional)<input class="mt-1 w-full rounded border p-2" name="color" value="{{ old('color', $motorcycle->color) }}"></label>
        <label>Kondisi<select class="mt-1 w-full rounded border p-2" name="condition" required><option value="new" @selected(old('condition', $motorcycle->condition) === 'new')>Baru</option><option value="used" @selected(old('condition', $motorcycle->condition) === 'used')>Bekas</option></select></label>
        <label>Status Stok<select class="mt-1 w-full rounded border p-2" name="stock_status" required><option value="available" @selected(old('stock_status', $motorcycle->stock_status ?? 'available') === 'available')>Tersedia</option><option value="reserved" @selected(old('stock_status', $motorcycle->stock_status) === 'reserved')>Dipesan</option><option value="sold" @selected(old('stock_status', $motorcycle->stock_status) === 'sold')>Terjual</option><option value="transit" @selected(old('stock_status', $motorcycle->stock_status) === 'transit')>Dalam Perjalanan</option></select></label>
        <label>Lokasi<select class="mt-1 w-full rounded border p-2" name="current_location_id"><option value="">Belum ditentukan</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected(old('current_location_id', $motorcycle->current_location_id) == $location->id)>{{ $location->branch->name }} - {{ $location->name }}</option>@endforeach</select></label>
        <label>Harga Perolehan<input class="mt-1 w-full rounded border p-2" type="number" step="0.01" name="purchase_cost" value="{{ old('purchase_cost', $motorcycle->purchase_cost) }}"></label>
        <label>Harga Jual<input class="mt-1 w-full rounded border p-2" type="number" step="0.01" name="selling_price" value="{{ old('selling_price', $motorcycle->selling_price) }}"></label>
        <label>Catatan<textarea class="mt-1 w-full rounded border p-2" name="notes">{{ old('notes', $motorcycle->notes) }}</textarea></label>
        <label>Deskripsi Produk<textarea class="mt-1 w-full rounded border p-2" name="description">{{ old('description', $motorcycle->description) }}</textarea></label>
    </div>
    <div class="mt-6 flex gap-3"><button class="rounded bg-blue-700 px-4 py-2 text-white" type="submit">Simpan</button><a class="rounded border px-4 py-2" href="{{ route('motorcycles.index') }}">Batal</a></div>
</form>

@if (! $motorcycle->exists)
    <script>
        document.querySelectorAll('[data-slot]').forEach((slot) => {
            const input = slot.querySelector('.motorcycle-image-input');
            const preview = slot.querySelector('.image-preview');
            const placeholder = slot.querySelector('.image-placeholder');
            const removeButton = slot.querySelector('.remove-image');

            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                if (! file) return;

                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
                removeButton.classList.remove('hidden');
            });

            removeButton.addEventListener('click', () => {
                input.value = '';
                preview.removeAttribute('src');
                preview.classList.add('hidden');
                placeholder.classList.remove('hidden');
                removeButton.classList.add('hidden');
            });
        });
    </script>
@endif
