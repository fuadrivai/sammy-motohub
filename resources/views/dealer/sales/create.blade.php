@extends('dealer.layouts.app')

@section('title', 'Buat Sales Order - Sammy MotoHub')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Buat Sales Order</h1>
        <button type="button" data-open-modal="customer-modal" class="rounded-lg border border-orange-200 px-4 py-2.5 text-sm font-semibold text-orange-600 hover:bg-orange-50">+ Customer Baru</button>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form class="mt-6 grid min-h-[calc(100vh-11rem)] w-full content-start gap-5 rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8 md:grid-cols-2 2xl:grid-cols-3" method="POST" action="{{ route('sales.store') }}">
        @csrf
        <input type="hidden" id="selected-motorcycle-id" name="motorcycle_id" value="{{ old('motorcycle_id') }}">

        <label class="text-sm font-semibold">Lead (opsional)
            <select class="mt-2 h-11 w-full rounded border px-3 font-normal" name="sales_lead_id">
                <option value="">Transaksi langsung tanpa lead</option>
                @foreach ($leads as $salesLead)
                    <option value="{{ $salesLead->id }}" @selected(old('sales_lead_id', $lead?->id) == $salesLead->id)>
                        {{ $salesLead->customer->name }} | {{ $salesLead->salesPerson?->name }} | {{ $salesLead->branch->name }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold">Customer
            <select class="mt-2 h-11 w-full rounded border px-3" name="customer_id" required>
                <option value="">Pilih customer</option>
                @foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id', $lead?->customer_id ?? request()->query('customer_id')) == $customer->id)>{{ $customer->name }} - {{ $customer->phone }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold">Cabang
            <select class="mt-2 h-11 w-full rounded border px-3" name="branch_id" required>
                <option value="">Pilih cabang</option>
                @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id', $lead?->branch_id ?? (auth()->user()->hasGlobalRoleScope() ? null : auth()->user()->branch_id)) == $branch->id)>{{ $branch->name }}</option>@endforeach
            </select>
        </label>
        @if (auth()->user()->isSalesManager())
            <label class="text-sm font-semibold">Sales penanggung jawab
                <select class="mt-2 h-11 w-full rounded border px-3" name="sales_person_id" required>
                    <option value="">Pilih sales</option>
                    @foreach ($salesPeople as $salesPerson)
                        <option value="{{ $salesPerson->id }}" @selected(old('sales_person_id', $lead?->sales_person_id) == $salesPerson->id)>{{ $salesPerson->name }} | {{ $salesPerson->branch?->name }}</option>
                    @endforeach
                </select>
            </label>
        @else
            <input type="hidden" name="sales_person_id" value="{{ auth()->user()->id }}">
        @endif
        <label class="text-sm font-semibold">Tanggal Penjualan
            <input class="mt-2 h-11 w-full rounded border px-3" type="date" name="sale_date" value="{{ old('sale_date', date('Y-m-d')) }}" required>
        </label>
        <label class="text-sm font-semibold">Sumber
            <select class="mt-2 h-11 w-full rounded border px-3" name="source">
                <option value="walk_in" @selected(old('source', $lead?->source) === 'walk_in' || old('source', $lead?->source) === null)>Walk-in customer</option>
                <option value="sales_proposal" @selected(old('source', $lead?->source) === 'sales_proposal')>Penawaran Sales</option>
            </select>
        </label>
        <label class="text-sm font-semibold">Cara Bayar
            <select class="mt-2 h-11 w-full rounded border px-3" name="payment_method">
                <option value="cash" @selected(old('payment_method') !== 'leasing')>Tunai/Lunas</option>
                <option value="leasing" @selected(old('payment_method') === 'leasing')>Leasing/Kredit</option>
            </select>
        </label>

        <div class="md:col-span-2 2xl:col-span-3">
            <p class="text-sm font-semibold">Unit <span class="text-red-500">*</span></p>
            <button type="button" data-open-modal="unit-modal" class="mt-2 flex h-14 w-full items-center justify-between rounded-lg border-2 border-dashed border-slate-300 px-4 text-left hover:border-orange-400">
                <span id="selected-unit-label" class="text-sm text-slate-400">Pilih unit tersedia</span>
                <span class="rounded bg-slate-900 px-3 py-2 text-xs font-semibold text-white">Pilih Motor</span>
            </button>
            <div id="selected-unit-card" class="mt-3 hidden overflow-hidden rounded-xl border border-orange-200 bg-orange-50">
                <div class="flex flex-col sm:flex-row">
                    <div class="h-36 bg-slate-100 sm:h-auto sm:w-40 sm:shrink-0">
                        <img id="selected-unit-image" class="hidden h-full w-full object-cover" alt="">
                        <div id="selected-unit-image-placeholder" class="grid h-full min-h-28 place-items-center text-xs text-slate-400">Belum ada gambar</div>
                    </div>
                    <div class="flex flex-1 flex-wrap items-start justify-between gap-4 p-4">
                        <div class="grid flex-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <p class="text-sm"><span class="block text-xs text-slate-500">Brand</span><span id="selected-unit-brand" class="font-semibold"></span></p>
                            <p class="text-sm"><span class="block text-xs text-slate-500">Model</span><span id="selected-unit-model" class="font-semibold"></span></p>
                            <p class="text-sm"><span class="block text-xs text-slate-500">Varian</span><span id="selected-unit-variant" class="font-semibold"></span></p>
                            <p class="text-sm"><span class="block text-xs text-slate-500">Tahun</span><span id="selected-unit-year" class="font-semibold"></span></p>
                            <p class="text-sm"><span class="block text-xs text-slate-500">Cabang</span><span id="selected-unit-branch" class="font-semibold"></span></p>
                            <p class="text-sm"><span class="block text-xs text-slate-500">Kode Stok</span><span id="selected-unit-code" class="font-semibold"></span></p>
                        </div>
                        <button id="remove-selected-unit" type="button" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                    </div>
                </div>
            </div>
        </div>

        <label class="text-sm font-semibold">Harga Jual
            <input class="mt-2 h-11 w-full rounded border px-3" type="number" step="0.01" name="selling_price" value="{{ old('selling_price') }}" required>
        </label>
        <label class="text-sm font-semibold">Diskon
            <input class="mt-2 h-11 w-full rounded border px-3" type="number" step="0.01" name="discount" value="{{ old('discount', 0) }}">
        </label>
        <label class="text-sm font-semibold">DP
            <input class="mt-2 h-11 w-full rounded border px-3" type="number" step="0.01" name="down_payment" value="{{ old('down_payment', 0) }}">
        </label>
        <label class="text-sm font-semibold">Catatan
            <textarea class="mt-2 w-full rounded border p-3" name="notes">{{ old('notes') }}</textarea>
        </label>
        <div class="flex items-start gap-3 md:col-span-2 2xl:col-span-3">
            <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Buat & Reservasi Unit</button>
            <a class="rounded-lg border px-4 py-2.5 text-sm font-semibold" href="{{ route('sales.index') }}">Batal</a>
        </div>
    </form>

    <div id="customer-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4" data-modal>
        <div class="w-full max-w-lg rounded-xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b p-5">
                <h2 class="font-bold">Customer Baru</h2>
                <button type="button" data-close-modal class="text-2xl leading-none text-slate-400">&times;</button>
            </div>
            <form class="grid gap-3 p-5" method="POST" action="{{ route('sales.customers.store') }}">
                @csrf
                <input class="h-10 rounded border px-3" name="name" placeholder="Nama" required>
                <input class="h-10 rounded border px-3" name="phone" placeholder="Telepon" required>
                <input class="h-10 rounded border px-3" name="email" type="email" placeholder="Email">
                <input class="h-10 rounded border px-3" name="address" placeholder="Alamat">
                <input class="h-10 rounded border px-3" name="identity_number" placeholder="Nomor identitas">
                <select class="h-10 rounded border px-3" name="source"><option value="walk_in">Walk-in</option><option value="sales_proposal">Penawaran Sales</option></select>
                <button class="rounded bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Tambah Customer</button>
            </form>
        </div>
    </div>

    <div id="unit-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4" data-modal>
        <div class="flex max-h-[88vh] w-full max-w-5xl flex-col rounded-xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b p-5">
                <div><h2 class="font-bold">Pilih Unit Tersedia</h2><p id="unit-filter-count" class="mt-1 text-xs text-slate-400">{{ $motorcycles->count() }} dari {{ $motorcycles->count() }} unit tersedia</p></div>
                <button type="button" data-close-modal class="text-2xl leading-none text-slate-400">&times;</button>
            </div>
            <div class="overflow-y-auto p-5">
                <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <label class="text-xs font-semibold text-slate-600 lg:col-span-2">Cari motor
                        <input id="unit-search" type="search" class="mt-1 h-10 w-full rounded border px-3 text-sm font-normal" placeholder="Brand, model, varian, tahun, kode stok">
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Cabang
                        <select id="unit-filter-branch" class="mt-1 h-10 w-full rounded border px-2 text-sm font-normal">
                            <option value="">Semua cabang</option>
                            @foreach($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Brand
                        <select id="unit-filter-brand" class="mt-1 h-10 w-full rounded border px-2 text-sm font-normal">
                            <option value="">Semua brand</option>
                            @foreach($motorcycles->pluck('motorcycleModel.brand')->filter()->unique('id')->sortBy('name') as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Varian
                        <select id="unit-filter-variant" class="mt-1 h-10 w-full rounded border px-2 text-sm font-normal">
                            <option value="">Semua varian</option>
                            @foreach($motorcycles->pluck('motorcycleVariant')->filter()->unique('id')->sortBy('name') as $variant)<option value="{{ $variant->id }}">{{ $variant->name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Model
                        <select id="unit-filter-model" class="mt-1 h-10 w-full rounded border px-2 text-sm font-normal">
                            <option value="">Semua model</option>
                            @foreach($motorcycles->pluck('motorcycleModel')->filter()->unique('id')->sortBy('name') as $model)<option value="{{ $model->id }}">{{ $model->name }}</option>@endforeach
                        </select>
                    </label>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($motorcycles as $motorcycle)
                        @php($image = $motorcycle->images->sortBy('sort_order')->first())
                        <button type="button" class="unit-card overflow-hidden rounded-xl border border-slate-200 text-left hover:border-orange-400 hover:shadow"
                            data-unit-id="{{ $motorcycle->id }}"
                            data-unit-brand-id="{{ $motorcycle->motorcycleModel->brand_id }}"
                            data-unit-model-id="{{ $motorcycle->motorcycle_model_id }}"
                            data-unit-variant-id="{{ $motorcycle->motorcycle_variant_id ?? '' }}"
                            data-unit-branch-id="{{ $motorcycle->location?->branch_id ?? '' }}"
                            data-unit-brand="{{ $motorcycle->motorcycleModel->brand->name }}"
                            data-unit-model="{{ $motorcycle->motorcycleModel->name }}"
                            data-unit-variant="{{ $motorcycle->motorcycleVariant?->name ?: '-' }}"
                            data-unit-year="{{ $motorcycle->production_year ?: '-' }}"
                            data-unit-branch="{{ $motorcycle->location?->branch?->name ?: '-' }}"
                            data-unit-code="{{ $motorcycle->stock_code }}"
                            data-unit-image="{{ $image ? asset('storage/'.$image->path) : '' }}">
                            <div class="aspect-[4/3] bg-slate-100">
                                @if ($image)<img class="h-full w-full object-cover" src="{{ asset('storage/'.$image->path) }}" alt="">@else<div class="grid h-full place-items-center text-xs text-slate-400">Belum ada gambar</div>@endif
                            </div>
                            <div class="p-4">
                                <p class="text-xs font-semibold uppercase text-orange-500">{{ $motorcycle->motorcycleModel->brand->name }}</p>
                                <p class="mt-1 font-bold">{{ $motorcycle->motorcycleModel->name }} {{ $motorcycle->motorcycleVariant?->name }}</p>
                                <p class="mt-2 text-xs text-slate-500">Tahun: {{ $motorcycle->production_year ?: '-' }}</p>
                                <p class="text-xs text-slate-500">Cabang: {{ $motorcycle->location?->branch?->name ?: '-' }}</p>
                                <p class="mt-2 text-xs font-semibold text-slate-600">{{ $motorcycle->stock_code }}</p>
                            </div>
                        </button>
                    @endforeach
                </div>
                <p id="unit-filter-empty" class="hidden py-10 text-center text-sm text-slate-500">Tidak ada unit yang sesuai dengan filter.</p>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const modal = document.getElementById(trigger.dataset.openModal);
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });

        document.querySelectorAll('[data-modal]').forEach((modal) => {
            modal.addEventListener('click', (event) => {
                if (event.target === modal || event.target.closest('[data-close-modal]')) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        });

        const unitCards = Array.from(document.querySelectorAll('.unit-card'));
        const selectedMotorcycleId = document.getElementById('selected-motorcycle-id');
        const selectedUnitCard = document.getElementById('selected-unit-card');
        const selectedUnitLabel = document.getElementById('selected-unit-label');
        const selectedUnitImage = document.getElementById('selected-unit-image');
        const selectedUnitImagePlaceholder = document.getElementById('selected-unit-image-placeholder');
        const unitFilters = {
            search: document.getElementById('unit-search'),
            branch: document.getElementById('unit-filter-branch'),
            brand: document.getElementById('unit-filter-brand'),
            variant: document.getElementById('unit-filter-variant'),
            model: document.getElementById('unit-filter-model'),
        };

        const filterUnits = () => {
            const searchTerm = unitFilters.search.value.trim().toLocaleLowerCase();
            let visibleCount = 0;

            unitCards.forEach((card) => {
                const searchText = [
                    card.dataset.unitBrand,
                    card.dataset.unitModel,
                    card.dataset.unitVariant,
                    card.dataset.unitYear,
                    card.dataset.unitBranch,
                    card.dataset.unitCode,
                ].join(' ').toLocaleLowerCase();
                const matches = (!searchTerm || searchText.includes(searchTerm))
                    && (!unitFilters.branch.value || card.dataset.unitBranchId === unitFilters.branch.value)
                    && (!unitFilters.brand.value || card.dataset.unitBrandId === unitFilters.brand.value)
                    && (!unitFilters.variant.value || card.dataset.unitVariantId === unitFilters.variant.value)
                    && (!unitFilters.model.value || card.dataset.unitModelId === unitFilters.model.value);

                card.classList.toggle('hidden', !matches);
                if (matches) {
                    visibleCount++;
                }
            });

            document.getElementById('unit-filter-count').textContent = `${visibleCount} dari ${unitCards.length} unit tersedia`;
            document.getElementById('unit-filter-empty').classList.toggle('hidden', visibleCount > 0);
        };

        const selectUnit = (card) => {
            selectedMotorcycleId.value = card.dataset.unitId;
            selectedUnitLabel.textContent = 'Ganti unit terpilih';
            selectedUnitLabel.classList.remove('text-slate-400');
            selectedUnitLabel.classList.add('font-semibold', 'text-slate-800');
            selectedUnitCard.classList.remove('hidden');
            document.getElementById('selected-unit-brand').textContent = card.dataset.unitBrand;
            document.getElementById('selected-unit-model').textContent = card.dataset.unitModel;
            document.getElementById('selected-unit-variant').textContent = card.dataset.unitVariant;
            document.getElementById('selected-unit-year').textContent = card.dataset.unitYear;
            document.getElementById('selected-unit-branch').textContent = card.dataset.unitBranch;
            document.getElementById('selected-unit-code').textContent = card.dataset.unitCode;
            document.querySelectorAll('.unit-card').forEach((item) => item.classList.remove('ring-2', 'ring-orange-500'));
            card.classList.add('ring-2', 'ring-orange-500');

            if (card.dataset.unitImage) {
                selectedUnitImage.src = card.dataset.unitImage;
                selectedUnitImage.classList.remove('hidden');
                selectedUnitImagePlaceholder.classList.add('hidden');
            } else {
                selectedUnitImage.removeAttribute('src');
                selectedUnitImage.classList.add('hidden');
                selectedUnitImagePlaceholder.classList.remove('hidden');
            }

            const modal = document.getElementById('unit-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        unitCards.forEach((card) => {
            card.addEventListener('click', () => selectUnit(card));
        });

        unitFilters.search.addEventListener('input', filterUnits);
        [unitFilters.branch, unitFilters.brand, unitFilters.variant, unitFilters.model].forEach((filter) => {
            filter.addEventListener('change', filterUnits);
        });

        document.getElementById('remove-selected-unit').addEventListener('click', () => {
            selectedMotorcycleId.value = '';
            selectedUnitCard.classList.add('hidden');
            selectedUnitLabel.textContent = 'Pilih unit tersedia';
            selectedUnitLabel.classList.remove('font-semibold', 'text-slate-800');
            selectedUnitLabel.classList.add('text-slate-400');
            unitCards.forEach((card) => card.classList.remove('ring-2', 'ring-orange-500'));
        });

        const previouslySelectedUnit = document.getElementById('selected-motorcycle-id').value;
        if (previouslySelectedUnit) {
            const card = unitCards.find((unitCard) => unitCard.dataset.unitId === previouslySelectedUnit);
            if (card) {
                selectUnit(card);
            } else {
                selectedMotorcycleId.value = '';
            }
        }

        filterUnits();
    </script>
@endsection
