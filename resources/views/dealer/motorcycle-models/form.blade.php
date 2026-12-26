@php($motorcycleModel = $motorcycleModel ?? new \App\Models\MotorcycleModel())
<form class="mt-6 grid min-h-[calc(100vh-11rem)] w-full content-start gap-5 rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8 md:grid-cols-2 2xl:grid-cols-3" method="POST" action="{{ $motorcycleModel->exists ? route('motorcycle-models.update', $motorcycleModel) : route('motorcycle-models.store') }}">
    @csrf
    @if ($motorcycleModel->exists)
        @method('PUT')
    @endif
    <label class="block text-sm font-semibold">Brand
        <select class="mt-2 h-11 w-full rounded border px-3" name="brand_id" required>
            <option value="">Pilih brand</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->id }}" @selected((string) old('brand_id', $motorcycleModel->brand_id) === (string) $brand->id)>{{ $brand->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="block text-sm font-semibold">Kode
        <input class="mt-2 h-11 w-full rounded border px-3" name="code" value="{{ old('code', $motorcycleModel->code) }}" required>
    </label>
    <label class="block text-sm font-semibold">Nama
        <input class="mt-2 h-11 w-full rounded border px-3" name="name" value="{{ old('name', $motorcycleModel->name) }}" required>
    </label>
    @if ($errors->any())
        <div class="text-sm text-red-600 md:col-span-2 2xl:col-span-3">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <div class="flex items-start gap-3 md:col-span-2 2xl:col-span-3">
        <button class="rounded bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan</button>
        <a class="rounded border px-4 py-2.5 text-sm" href="{{ route('motorcycle-models.index') }}">Batal</a>
    </div>
</form>
