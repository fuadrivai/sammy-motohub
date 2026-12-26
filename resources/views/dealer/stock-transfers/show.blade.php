@extends('dealer.layouts.app')

@section('title', $transfer->transfer_number.' - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Detail transfer stok</p><h1 class="mt-1 text-2xl font-bold">{{ $transfer->transfer_number }}</h1></div>
        <a href="{{ route('stock-transfers.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <section class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Status</p><p class="mt-2 font-bold capitalize">{{ $transfer->status }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Lokasi Asal</p><p class="mt-2 font-bold">{{ $transfer->fromLocation->branch?->name }} - {{ $transfer->fromLocation->name }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Lokasi Tujuan</p><p class="mt-2 font-bold">{{ $transfer->toLocation->branch?->name }} - {{ $transfer->toLocation->name }}</p></div>
    </section>

    <section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="border-b p-5 font-bold">Unit Dalam Transfer</div>
        <div class="divide-y">
            @foreach ($transfer->items as $item)
                <div class="flex items-center justify-between p-4 text-sm"><div><p class="font-semibold">{{ $item->motorcycle->stock_code }}</p><p class="text-slate-500">{{ $item->motorcycle->motorcycleModel->brand->name }} {{ $item->motorcycle->motorcycleModel->name }}</p></div><a class="text-orange-600" href="{{ route('motorcycles.show', $item->motorcycle) }}">Lihat Unit</a></div>
            @endforeach
        </div>
    </section>

    <div class="mt-6 flex flex-wrap gap-3">
        @if ($transfer->status === 'draft')
            <form method="POST" action="{{ route('stock-transfers.dispatch', $transfer) }}">@csrf<button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Kirim Transfer</button></form>
            <form method="POST" action="{{ route('stock-transfers.cancel', $transfer) }}">@csrf<button class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-600">Batalkan</button></form>
        @elseif ($transfer->status === 'in_transit')
            <form method="POST" action="{{ route('stock-transfers.receive', $transfer) }}">@csrf<button class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white">Konfirmasi Penerimaan</button></form>
        @endif
    </div>
@endsection
