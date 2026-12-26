@php($variant = $variant ?? new \App\Models\MotorcycleVariant())
<form class="mt-6 grid min-h-[calc(100vh-11rem)] w-full content-start gap-5 rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8 md:grid-cols-2 2xl:grid-cols-3" method="POST" action="{{ $variant->exists ? route('motorcycle-variants.update', $variant) : route('motorcycle-variants.store') }}">
    @csrf
    @if ($variant->exists)
        @method('PUT')
    @endif
    <label class="block text-sm font-semibold">Model
        <select class="mt-2 h-11 w-full rounded border px-3" name="motorcycle_model_id" required>
            <option value="">Pilih model</option>
            @foreach ($models as $model)
                <option value="{{ $model->id }}" @selected((string) old('motorcycle_model_id', $variant->motorcycle_model_id) === (string) $model->id)>{{ $model->brand->name }} {{ $model->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="block text-sm font-semibold">Kode
        <input class="mt-2 h-11 w-full rounded border px-3" name="code" value="{{ old('code', $variant->code) }}" required>
    </label>
    <label class="block text-sm font-semibold">Nama
        <input class="mt-2 h-11 w-full rounded border px-3" name="name" value="{{ old('name', $variant->name) }}" required>
    </label>
    <label class="block text-sm font-semibold">Kapasitas Mesin (cc)
        <input class="mt-2 h-11 w-full rounded border px-3" type="number" name="engine_capacity" value="{{ old('engine_capacity', $variant->engine_capacity) }}">
    </label>
    <label class="block text-sm font-semibold">Status
        <select class="mt-2 h-11 w-full rounded border px-3" name="is_active">
            <option value="1" @selected((string) old('is_active', $variant->exists ? (int) $variant->is_active : 1) === '1')>Aktif</option>
            <option value="0" @selected((string) old('is_active', $variant->exists ? (int) $variant->is_active : 1) === '0')>Nonaktif</option>
        </select>
    </label>
    @if ($errors->any())
        <div class="text-sm text-red-600 md:col-span-2 2xl:col-span-3">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <div class="flex items-start gap-3 md:col-span-2 2xl:col-span-3">
        <button class="rounded bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan</button>
        <a class="rounded border px-4 py-2.5 text-sm" href="{{ route('motorcycle-variants.index') }}">Batal</a>
    </div>
</form>
