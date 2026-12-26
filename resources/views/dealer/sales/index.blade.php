@extends('dealer.layouts.app')

@section('title', 'Penjualan - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Walk-in dan penawaran sales</p><h1 class="mt-1 text-2xl font-bold">Penjualan</h1></div>
        <div class="flex gap-3">
            @if (auth()->user()->hasPermission('sales.leads.view'))
                <a href="{{ route('sales-leads.index') }}" class="rounded-lg border border-orange-200 px-4 py-2.5 text-sm font-semibold text-orange-600">Leads</a>
            @endif
            @if (auth()->user()->hasPermission('sales.orders.create'))
                <a href="{{ route('sales.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Sales Order</a>
            @endif
        </div>
    </div>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penjualan">
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Sales Order</p>
            <p class="mt-2 text-3xl font-bold">{{ number_format((int) $summary->total_orders) }}</p>
        </div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dalam Proses</p>
            <p class="mt-2 text-3xl font-bold text-orange-500">{{ number_format((int) $summary->in_progress_orders) }}</p>
        </div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Unit Terjual</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format((int) $summary->delivered_orders) }}</p>
        </div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Nilai Penjualan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">Rp {{ number_format((float) $summary->delivered_revenue, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Dihitung dari unit yang sudah diserahterimakan</p>
        </div>
    </section>

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6" method="GET" action="{{ route('sales.index') }}">
        <label class="text-xs font-semibold text-slate-600">Cari SO, customer, telepon, atau kode unit
            <input class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Masukkan kata kunci">
        </label>
        <label class="text-xs font-semibold text-slate-600">Dari tanggal
            <input class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
        </label>
        <label class="text-xs font-semibold text-slate-600">Sampai tanggal
            <input class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
        </label>
        <label class="text-xs font-semibold text-slate-600">Status
            <select class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" name="status">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Sumber
            <select class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" name="source">
                <option value="">Semua sumber</option>
                <option value="walk_in" @selected(($filters['source'] ?? '') === 'walk_in')>Walk-in</option>
                <option value="sales_proposal" @selected(($filters['source'] ?? '') === 'sales_proposal')>Penawaran sales</option>
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Metode pembayaran
            <select class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" name="payment_method">
                <option value="">Semua metode</option>
                <option value="cash" @selected(($filters['payment_method'] ?? '') === 'cash')>Cash</option>
                <option value="leasing" @selected(($filters['payment_method'] ?? '') === 'leasing')>Leasing</option>
            </select>
        </label>
        @if (auth()->user()->hasGlobalRoleScope())
            <label class="text-xs font-semibold text-slate-600">Cabang
                <select class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" name="branch_id">
                    <option value="">Semua cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @if (auth()->user()->isSalesManager())
            <label class="text-xs font-semibold text-slate-600">Sales
                <select class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" name="sales_person_id">
                    <option value="">Semua sales</option>
                    @foreach ($salesPeople as $salesPerson)
                        <option value="{{ $salesPerson->id }}" @selected((string) ($filters['sales_person_id'] ?? '') === (string) $salesPerson->id)>{{ $salesPerson->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <div class="flex items-end gap-2">
            <button class="h-10 flex-1 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white">Filter</button>
            <a class="h-10 rounded-lg border px-3 py-2 text-sm font-semibold" href="{{ route('sales.index') }}">Reset</a>
        </div>
    </form>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form class="mt-4 flex justify-end" method="GET" action="{{ route('sales.index') }}">
        @foreach ($filters as $name => $value)
            @if ($name !== 'per_page' && $value !== null && $value !== '')
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <label class="flex items-center gap-2 text-sm text-slate-600">
            Jumlah per halaman
            <select class="h-10 rounded-lg border px-3" name="per_page" onchange="this.form.submit()" aria-label="Jumlah data per halaman">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
    </form>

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
