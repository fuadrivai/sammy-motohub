@extends('dealer.layouts.app')

@section('title', 'Purchasing - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Purchase Order dan penerimaan barang</p><h1 class="mt-1 text-2xl font-bold">Purchasing</h1></div>
        <a href="{{ route('purchasing.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Buat Purchase Order</a>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4">No. PO</th><th class="p-4">Supplier</th><th class="p-4">Tanggal</th><th class="p-4">Total</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($purchaseOrders as $po)
                        <tr class="border-t"><td class="p-4 font-semibold text-orange-600">{{ $po->po_number }}</td><td class="p-4">{{ $po->supplier->name }}</td><td class="p-4">{{ $po->order_date->format('d M Y') }}</td><td class="p-4">Rp {{ number_format((float) $po->total, 0, ',', '.') }}</td><td class="p-4">{{ $po->status }}</td><td class="p-4"><a class="rounded border border-orange-200 px-3 py-2 text-xs font-semibold text-orange-600" href="{{ route('purchasing.show', $po) }}">Detail</a></td></tr>
                    @empty
                        <tr><td colspan="6" class="p-10 text-center text-slate-400">Belum ada Purchase Order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $purchaseOrders->links() }}</div>
    </section>
@endsection
