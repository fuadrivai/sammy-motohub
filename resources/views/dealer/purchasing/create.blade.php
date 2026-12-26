@extends('dealer.layouts.app')

@section('title', 'Buat Purchase Order - Sammy MotoHub')

@section('content')
    <h1 class="text-2xl font-bold">Buat Purchase Order</h1>
    @if ($errors->any())<div class="mt-5 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    @if (auth()->user()->isSuperAdmin())
    <details class="mt-5 max-w-xl rounded-xl border border-slate-200 bg-white p-4">
        <summary class="cursor-pointer text-sm font-semibold text-orange-600">Supplier belum ada? Tambah cepat</summary>
        <form class="mt-4 grid gap-3" method="POST" action="{{ route('purchasing.suppliers') }}">
            @csrf
            <input class="h-10 rounded border px-3" name="code" placeholder="Kode Supplier" required>
            <input class="h-10 rounded border px-3" name="name" placeholder="Nama Supplier" required>
            <input class="h-10 rounded border px-3" name="phone" placeholder="Telepon">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Tambah Supplier</button>
        </form>
    </details>
    @endif

    <form class="mt-6 min-h-[calc(100vh-11rem)] w-full rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8" method="POST" action="{{ route('purchasing.store') }}">
        @csrf
        <div class="grid gap-5 md:grid-cols-4">
            <label class="text-sm font-semibold">Supplier<select class="mt-2 h-11 w-full rounded border px-3" name="supplier_id" required><option value="">Pilih Supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></label>
            @if (auth()->user()->hasGlobalRoleScope())
                <label class="text-sm font-semibold">Cabang<select class="mt-2 h-11 w-full rounded border px-3" name="branch_id"><option value="">Pusat</option>@foreach($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select></label>
            @else
                <input type="hidden" name="branch_id" value="{{ auth()->user()->branch_id }}">
                <div class="text-sm font-semibold">Cabang<p class="mt-2 rounded border bg-slate-50 px-3 py-3 font-normal">{{ $branches->first()?->name ?? '-' }}</p></div>
            @endif
            <label class="text-sm font-semibold">Tanggal PO<input class="mt-2 h-11 w-full rounded border px-3" type="date" name="order_date" value="{{ date('Y-m-d') }}" required></label>
            <label class="text-sm font-semibold">Estimasi Terima<input class="mt-2 h-11 w-full rounded border px-3" type="date" name="expected_date"></label>
        </div>

        <div class="mt-6 flex items-center justify-between"><h2 class="font-bold">Item PO</h2><button id="add-po-item" type="button" class="rounded border px-3 py-2 text-sm font-semibold text-orange-600">+ Tambah Item</button></div>
        <div id="po-items" class="mt-3 space-y-3">
            <div class="po-item grid gap-3 rounded-lg border p-4 md:grid-cols-[2fr_2fr_1fr_1fr]">
                <select class="h-11 rounded border px-3" name="items[0][motorcycle_model_id]" required><option value="">Pilih Model</option>@foreach($models as $model)<option value="{{ $model->id }}">{{ $model->brand->name }} {{ $model->name }}</option>@endforeach</select>
                <select class="h-11 rounded border px-3" name="items[0][motorcycle_variant_id]">
                    <option value="">Variant (opsional)</option>
                    @foreach($models as $model)
                        @foreach($model->variants as $variant)
                            <option value="{{ $variant->id }}">{{ $model->brand->name }} {{ $model->name }} - {{ $variant->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <input class="h-11 rounded border px-3" type="number" min="1" name="items[0][quantity]" placeholder="Qty" required>
                <input class="h-11 rounded border px-3" type="number" min="0" step="0.01" name="items[0][unit_price]" placeholder="Harga/unit" required>
            </div>
        </div>

        <div class="mt-5 grid gap-4 md:grid-cols-2"><label class="text-sm font-semibold">Pajak<textarea class="mt-2 h-11 w-full rounded border px-3" name="tax">0</textarea></label><label class="text-sm font-semibold">Catatan<textarea class="mt-2 h-20 w-full rounded border p-3" name="notes"></textarea></label></div>
        <div class="mt-6 flex gap-3"><button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan PO</button><a class="rounded-lg border px-4 py-2.5 text-sm font-semibold" href="{{ route('purchasing.index') }}">Batal</a></div>
    </form>

    <script>
        const container = document.getElementById('po-items');
        document.getElementById('add-po-item').addEventListener('click', () => {
            const index = container.querySelectorAll('.po-item').length;
            const template = container.querySelector('.po-item').cloneNode(true);
            template.querySelectorAll('input,select').forEach((input) => {
                input.name = input.name.replace(/items\[\d+\]/, 'items[' + index + ']');
                if (input.tagName === 'INPUT') input.value = '';
                if (input.tagName === 'SELECT') input.selectedIndex = 0;
            });
            container.appendChild(template);
        });
    </script>
@endsection
