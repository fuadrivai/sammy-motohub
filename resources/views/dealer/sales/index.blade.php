@extends('dealer.layouts.app')

@section('title', 'Penjualan - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Walk-in dan penawaran sales</p><h1 class="mt-1 text-2xl font-bold">Penjualan</h1></div>
        <div class="flex gap-3">
            <a href="{{ route('sales-leads.index') }}" class="rounded-lg border border-orange-200 px-4 py-2.5 text-sm font-semibold text-orange-600">Leads</a>
            <a href="{{ route('sales.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Sales Order</a>
        </div>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4">No. SO</th><th class="p-4">Customer / Lead</th><th class="p-4">Unit</th><th class="p-4">Sales owner</th><th class="p-4">Pembayaran</th><th class="p-4">Total</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($salesOrders as $salesOrder)
                        <tr class="border-t">
                            <td class="p-4 font-semibold text-orange-600">{{ $salesOrder->so_number }}</td>
                            <td class="p-4"><p>{{ $salesOrder->customer->name }}</p><p class="text-xs text-slate-500">{{ $salesOrder->salesLead ? 'Lead #'.$salesOrder->sales_lead_id : 'Transaksi langsung' }}</p></td>
                            <td class="p-4">{{ $salesOrder->motorcycle?->stock_code ?: '-' }}</td>
                            <td class="p-4">{{ $salesOrder->salesPerson?->name ?? '-' }}</td>
                            <td class="p-4 capitalize">{{ $salesOrder->payment_method }}</td>
                            <td class="p-4">Rp {{ number_format((float) $salesOrder->total, 0, ',', '.') }}</td>
                            <td class="p-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold">{{ str_replace('_', ' ', ucfirst($salesOrder->status)) }}</span></td>
                            <td class="p-4"><a class="rounded border border-orange-200 px-3 py-2 text-xs font-semibold text-orange-600" href="{{ route('sales.show', $salesOrder) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada Sales Order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $salesOrders->links() }}</div>
    </section>
@endsection
