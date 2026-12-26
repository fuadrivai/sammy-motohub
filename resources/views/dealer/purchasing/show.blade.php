@extends('dealer.layouts.app')

@section('title', $purchaseOrder->po_number.' - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm text-slate-500">Purchase Order</p><h1 class="mt-1 text-2xl font-bold">{{ $purchaseOrder->po_number }}</h1></div><div class="flex gap-2"><a href="{{ route('purchasing.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Kembali</a>@if($purchaseOrder->status !== 'received')<a href="{{ route('purchasing.receipt.create', $purchaseOrder) }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Buat Goods Receipt</a>@endif</div></div>

    <section class="mt-6 grid gap-4 md:grid-cols-4">
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Supplier</p><p class="mt-2 font-bold">{{ $purchaseOrder->supplier->name }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Tanggal</p><p class="mt-2 font-bold">{{ $purchaseOrder->order_date->format('d M Y') }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Status</p><p class="mt-2 font-bold">{{ $purchaseOrder->status }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Total</p><p class="mt-2 font-bold">Rp {{ number_format((float) $purchaseOrder->total, 0, ',', '.') }}</p></div>
    </section>

    <section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm"><div class="border-b p-5 font-bold">Item PO</div><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Model</th><th class="p-4 text-left">Variant</th><th class="p-4 text-right">Qty</th><th class="p-4 text-right">Harga</th><th class="p-4 text-right">Subtotal</th></tr></thead><tbody>@foreach($purchaseOrder->items as $item)<tr class="border-t"><td class="p-4">{{ $item->motorcycleModel->brand->name }} {{ $item->motorcycleModel->name }}</td><td class="p-4">{{ $item->motorcycleVariant?->name ?: '-' }}</td><td class="p-4 text-right">{{ $item->quantity }}</td><td class="p-4 text-right">{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td><td class="p-4 text-right">{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td></tr>@endforeach</tbody></table></section>
@endsection
