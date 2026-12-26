@extends('dealer.layouts.app')

@section('title', 'Transfer Stok - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Perpindahan unit antar lokasi/cabang</p><h1 class="mt-1 text-2xl font-bold">Transfer Stok</h1></div>
        <a href="{{ route('stock-transfers.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Buat Transfer</a>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4">No. Transfer</th><th class="p-4">Asal</th><th class="p-4">Tujuan</th><th class="p-4">Unit</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($transfers as $transfer)
                        <tr class="border-t">
                            <td class="p-4 font-semibold text-orange-600">{{ $transfer->transfer_number }}</td>
                            <td class="p-4">{{ $transfer->fromLocation->branch?->name }} - {{ $transfer->fromLocation->name }}</td>
                            <td class="p-4">{{ $transfer->toLocation->branch?->name }} - {{ $transfer->toLocation->name }}</td>
                            <td class="p-4">{{ $transfer->items->count() }}</td>
                            <td class="p-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold">{{ $transfer->status }}</span></td>
                            <td class="p-4"><a class="rounded-lg border border-orange-200 px-3 py-2 text-xs font-semibold text-orange-600" href="{{ route('stock-transfers.show', $transfer) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-10 text-center text-slate-400">Belum ada transfer stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $transfers->links() }}</div>
    </section>
@endsection
