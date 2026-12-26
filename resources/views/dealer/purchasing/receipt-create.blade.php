@extends('dealer.layouts.app')

@section('title', 'Buat Goods Receipt')

@section('content')
    <h1 class="text-2xl font-bold">Goods Receipt - {{ $purchaseOrder->po_number }}</h1>
    @if ($errors->any())<div class="mt-5 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form class="mt-6 min-h-[calc(100vh-11rem)] w-full rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8" method="POST" action="{{ route('purchasing.receipt.store', $purchaseOrder) }}">
        @csrf
        <div class="grid gap-5 md:grid-cols-2">
            <label class="text-sm font-semibold">Lokasi Penerimaan<select class="mt-2 h-11 w-full rounded border px-3" name="location_id" required><option value="">Pilih lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->branch?->name }} - {{ $location->name }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold">Tanggal Terima<input class="mt-2 h-11 w-full rounded border px-3" type="date" name="receipt_date" value="{{ date('Y-m-d') }}" required></label>
        </div>

        <div class="mt-6 space-y-4">
            @php($unitIndex = 0)
            @foreach($purchaseOrder->items as $item)
                @for($i = 0; $i < $item->quantity; $i++)
                    <div class="grid gap-3 rounded-lg border p-4 md:grid-cols-4">
                        <div class="text-sm"><p class="font-semibold">{{ $item->motorcycleModel->brand->name }} {{ $item->motorcycleModel->name }}</p><p class="text-slate-500">{{ $item->motorcycleVariant?->name ?: 'Tanpa variant' }}</p><input type="hidden" name="units[{{ $unitIndex }}][purchase_order_item_id]" value="{{ $item->id }}"></div>
                        <input class="h-11 rounded border px-3" name="units[{{ $unitIndex }}][stock_code]" placeholder="Kode Unit" required>
                        <input class="h-11 rounded border px-3" name="units[{{ $unitIndex }}][engine_number]" placeholder="Nomor Mesin" required>
                        <input class="h-11 rounded border px-3" name="units[{{ $unitIndex }}][chassis_number]" placeholder="Nomor Rangka" required>
                    </div>
                    @php($unitIndex++)
                @endfor
            @endforeach
        </div>
        <div class="mt-6 flex gap-3"><button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan Draft Receipt</button><a class="rounded-lg border px-4 py-2.5 text-sm font-semibold" href="{{ route('purchasing.show', $purchaseOrder) }}">Batal</a></div>
    </form>
@endsection
