<div>
    <!-- When there is no desire, all things are at peace. - Laozi -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Peringkat Sales - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Unit dihitung saat serah-terima selesai</p>
            <h1 class="mt-1 text-2xl font-bold">Peringkat Penjualan Sales</h1>
        </div>
        @if (auth()->user()->hasPermission('sales.team.view'))
            <a href="{{ route('sales-team.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Kelola Tim Sales</a>
        @endif
    </div>

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4" method="GET">
        <label class="text-xs font-semibold text-slate-600">Dari tanggal
            <input class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" type="date" name="start_date" value="{{ $startDate }}">
        </label>
        <label class="text-xs font-semibold text-slate-600">Sampai tanggal
            <input class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" type="date" name="end_date" value="{{ $endDate }}">
        </label>
        <label class="text-xs font-semibold text-slate-600">Cabang
            <select class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" name="branch_id">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </label>
        <button class="self-end rounded-lg border px-4 py-2 text-sm font-semibold">Terapkan</button>
    </form>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="mt-5 overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                    <tr><th class="p-4">Peringkat</th><th class="p-4">Sales</th><th class="p-4">Cabang</th><th class="p-4">Leads</th><th class="p-4">SO dari lead</th><th class="p-4">Konversi Lead ke SO</th><th class="p-4">Unit diserahterimakan</th><th class="p-4">Pendapatan bersih</th></tr>
                </thead>
                <tbody>
                    @forelse ($rankings as $index => $ranking)
                        <tr class="border-t">
                            <td class="p-4 font-bold">{{ $index + 1 }}</td>
                            <td class="p-4 font-semibold">{{ $ranking->name }}</td>
                            <td class="p-4">{{ $ranking->branch_name ?? '-' }}</td>
                            <td class="p-4">{{ number_format((int) $ranking->leads_created) }}</td>
                            <td class="p-4">{{ number_format((int) $ranking->sales_orders_created) }}</td>
                            <td class="p-4">{{ number_format((float) $ranking->conversion_rate, 1) }}%</td>
                            <td class="p-4">{{ number_format((int) $ranking->sold_units) }}</td>
                            <td class="p-4">Rp {{ number_format((float) $ranking->net_revenue, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-10 text-center text-slate-400">Belum ada sales untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t p-4 text-xs text-slate-500">Reservasi, Sales Order batal, dan unit yang belum diserahterimakan tidak masuk peringkat.</p>
    </section>
@endsection
