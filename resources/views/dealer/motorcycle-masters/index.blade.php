@extends('dealer.layouts.app')

@section('title', 'Master Kendaraan - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">{{ auth()->user()->hasPermission('motorcycle-masters.manage') ? 'Kelola hierarki kendaraan dari satu halaman' : 'Referensi katalog kendaraan bersama seluruh cabang' }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Master Kendaraan</h1>
        </div>
        <a href="{{ route('motorcycles.create') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600">Buka Inventori</a>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    @php($activeTab = request('tab', 'brands'))
    <div class="mt-6 flex gap-2 overflow-x-auto border-b border-slate-200" data-master-tabs>
        @foreach (['brands' => 'Brand', 'models' => 'Model', 'variants' => 'Variant', 'colors' => 'Warna'] as $tab => $label)
            <button type="button" data-tab="{{ $tab }}" class="master-tab border-b-2 px-4 py-3 text-sm font-semibold {{ $activeTab === $tab ? 'border-orange-500 text-orange-600' : 'border-transparent text-slate-500' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="mt-5" data-panel="brands" @if($activeTab !== 'brands') hidden @endif>
        <div class="{{ auth()->user()->hasPermission('motorcycle-masters.manage') ? 'grid gap-5 lg:grid-cols-[340px_1fr]' : '' }}">
            @if (auth()->user()->hasPermission('motorcycle-masters.manage'))
            <form class="h-fit rounded-xl border border-slate-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('brands.store') }}">
                @csrf <input type="hidden" name="_redirect_tab" value="brands">
                <h2 class="font-bold">Tambah Brand</h2>
                <p class="mt-1 text-xs text-slate-400">Contoh: Yamaha, Honda</p>
                <label class="mt-4 block text-sm font-semibold">Kode<input class="mt-2 h-11 w-full rounded-lg border px-3" name="code" required></label>
                <label class="mt-4 block text-sm font-semibold">Nama<input class="mt-2 h-11 w-full rounded-lg border px-3" name="name" required></label>
                <button class="mt-5 w-full rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan Brand</button>
            </form>
            @endif
            <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
                <table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Kode</th><th class="p-4 text-left">Nama</th><th class="p-4 text-left">Aksi</th></tr></thead><tbody>
                @foreach ($brands as $brand)<tr class="border-t"><td class="p-4 font-semibold text-orange-600">{{ $brand->code }}</td><td class="p-4">{{ $brand->name }}</td><td class="p-4">@if (auth()->user()->hasPermission('motorcycle-masters.manage'))<a class="text-orange-600" href="{{ route('brands.edit', $brand) }}">Edit</a>@else<span class="text-slate-400">Lihat</span>@endif</td></tr>@endforeach
                </tbody></table>
            </div>
        </div>
    </div>

    <div class="mt-5" data-panel="models" @if($activeTab !== 'models') hidden @endif>
        <div class="{{ auth()->user()->hasPermission('motorcycle-masters.manage') ? 'grid gap-5 lg:grid-cols-[340px_1fr]' : '' }}">
            @if (auth()->user()->hasPermission('motorcycle-masters.manage'))
            <form class="h-fit rounded-xl border border-slate-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('motorcycle-models.store') }}">
                @csrf
                <input type="hidden" name="_redirect_tab" value="models">
                <h2 class="font-bold">Tambah Model</h2><p class="mt-1 text-xs text-slate-400">Pilih brand terlebih dahulu</p>
                <label class="mt-4 block text-sm font-semibold">Brand<select class="mt-2 h-11 w-full rounded-lg border px-3" name="brand_id" required><option value="">Pilih Brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach</select></label>
                <label class="mt-4 block text-sm font-semibold">Kode Model<input class="mt-2 h-11 w-full rounded-lg border px-3" name="code" required></label>
                <label class="mt-4 block text-sm font-semibold">Nama Model<input class="mt-2 h-11 w-full rounded-lg border px-3" name="name" required></label>
                <button class="mt-5 w-full rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan Model</button>
            </form>
            @endif
            <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Brand</th><th class="p-4 text-left">Kode</th><th class="p-4 text-left">Model</th></tr></thead><tbody>@foreach($models as $model)<tr class="border-t"><td class="p-4">{{ $model->brand->name }}</td><td class="p-4 font-semibold text-orange-600">{{ $model->code }}</td><td class="p-4">{{ $model->name }}</td></tr>@endforeach</tbody></table></div>
        </div>
    </div>

    <div class="mt-5" data-panel="variants" @if($activeTab !== 'variants') hidden @endif>
        <div class="{{ auth()->user()->hasPermission('motorcycle-masters.manage') ? 'grid gap-5 lg:grid-cols-[340px_1fr]' : '' }}">
            @if (auth()->user()->hasPermission('motorcycle-masters.manage'))
            <form class="h-fit rounded-xl border border-slate-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('motorcycle-variants.store') }}">
                @csrf
                <input type="hidden" name="_redirect_tab" value="variants">
                <h2 class="font-bold">Tambah Variant</h2><p class="mt-1 text-xs text-slate-400">Pilih model yang tersedia</p>
                <label class="mt-4 block text-sm font-semibold">Model<select class="mt-2 h-11 w-full rounded-lg border px-3" name="motorcycle_model_id" required><option value="">Pilih Model</option>@foreach($models as $model)<option value="{{ $model->id }}">{{ $model->brand->name }} {{ $model->name }}</option>@endforeach</select></label>
                <label class="mt-4 block text-sm font-semibold">Kode<input class="mt-2 h-11 w-full rounded-lg border px-3" name="code" required></label>
                <label class="mt-4 block text-sm font-semibold">Nama Variant<input class="mt-2 h-11 w-full rounded-lg border px-3" name="name" required></label>
                <label class="mt-4 block text-sm font-semibold">Kapasitas Mesin (cc)<input class="mt-2 h-11 w-full rounded-lg border px-3" type="number" name="engine_capacity" min="1"></label>
                <input type="hidden" name="is_active" value="1">
                <button class="mt-5 w-full rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan Variant</button>
            </form>
            @endif
            <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Model</th><th class="p-4 text-left">Kode</th><th class="p-4 text-left">Variant</th></tr></thead><tbody>@foreach($variants as $variant)<tr class="border-t"><td class="p-4">{{ $variant->motorcycleModel->brand->name }} {{ $variant->motorcycleModel->name }}</td><td class="p-4 font-semibold text-orange-600">{{ $variant->code }}</td><td class="p-4">{{ $variant->name }}</td></tr>@endforeach</tbody></table></div>
        </div>
    </div>

    <div class="mt-5" data-panel="colors" @if($activeTab !== 'colors') hidden @endif>
        <div class="{{ auth()->user()->hasPermission('motorcycle-masters.manage') ? 'grid gap-5 lg:grid-cols-[340px_1fr]' : '' }}">
            @if (auth()->user()->hasPermission('motorcycle-masters.manage'))
            <form class="h-fit rounded-xl border border-slate-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('motorcycle-colors.store') }}">
                @csrf
                <h2 class="font-bold">Tambah Warna</h2>
                <label class="mt-4 block text-sm font-semibold">Kode<input class="mt-2 h-11 w-full rounded-lg border px-3" name="code" required></label>
                <label class="mt-4 block text-sm font-semibold">Nama<input class="mt-2 h-11 w-full rounded-lg border px-3" name="name" required></label>
                <input type="hidden" name="is_active" value="1">
                <button class="mt-5 w-full rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan Warna</button>
            </form>
            @endif
            <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Kode</th><th class="p-4 text-left">Nama</th></tr></thead><tbody>@foreach($colors as $color)<tr class="border-t"><td class="p-4 font-semibold text-orange-600">{{ $color->code }}</td><td class="p-4">{{ $color->name }}</td></tr>@endforeach</tbody></table></div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-tab]').forEach((button) => {
            button.addEventListener('click', () => {
                const tab = button.dataset.tab;
                document.querySelectorAll('[data-panel]').forEach((panel) => panel.hidden = panel.dataset.panel !== tab);
                document.querySelectorAll('[data-tab]').forEach((item) => {
                    item.classList.toggle('border-orange-500', item === button);
                    item.classList.toggle('text-orange-600', item === button);
                    item.classList.toggle('border-transparent', item !== button);
                    item.classList.toggle('text-slate-500', item !== button);
                });
                history.replaceState(null, '', '?tab=' + tab);
            });
        });
    </script>
@endsection
