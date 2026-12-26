@extends('dealer.layouts.app')

@section('title', $receipt->receipt_number)

@section('content')
    <div class="flex items-end justify-between"><div><p class="text-sm text-slate-500">Goods Receipt</p><h1 class="mt-1 text-2xl font-bold">{{ $receipt->receipt_number }}</h1></div><a href="{{ route('purchasing.show', $receipt->purchaseOrder) }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Kembali ke PO</a></div>
    @if ($errors->any())<div class="mt-5 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div class="mt-6 grid gap-4 md:grid-cols-3"><div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Status</p><p class="mt-2 font-bold">{{ $receipt->status }}</p></div><div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Lokasi</p><p class="mt-2 font-bold">{{ $receipt->location->branch?->name }} - {{ $receipt->location->name }}</p></div><div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-400">Tanggal</p><p class="mt-2 font-bold">{{ $receipt->receipt_date->format('d M Y') }}</p></div></div>
    <section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Kode Unit</th><th class="p-4 text-left">No. Mesin</th><th class="p-4 text-left">No. Rangka</th></tr></thead><tbody>@foreach($receipt->items as $item)<tr class="border-t"><td class="p-4">{{ $item->stock_code }}</td><td class="p-4">{{ $item->engine_number }}</td><td class="p-4">{{ $item->chassis_number }}</td></tr>@endforeach</tbody></table></section>
    @if ($receipt->status === 'draft')
        <form class="mt-6" method="POST" action="{{ route('purchasing.receipt.post', $receipt) }}">@csrf<button class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white">Posting & Buat Unit Inventori</button></form>
    @endif
@endsection
