<div>
    <!-- I begin to speak only when I am certain what I will say is not better left unsaid. - Cato the Younger -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Target & Komisi - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Target bulanan dan hasil berdasarkan serah-terima unit</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Target & Komisi Sales</h1>
        </div>
        @if (auth()->user()->hasPermission('sales.ranking.view'))
            <a href="{{ route('sales-ranking.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Peringkat Sales</a>
        @endif
    </div>

    @if (session('success'))
        <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-3" method="GET" action="{{ route('sales-performance.index') }}">
        <label class="text-xs font-semibold text-slate-600">Periode
            @include('dealer.sales.performance.month-picker', ['name' => 'period', 'value' => $period, 'id' => 'performance-period-filter'])
        </label>
        @if (auth()->user()->hasGlobalRoleScope())
            <label class="text-xs font-semibold text-slate-600">Cabang
                <select class="mt-1 h-10 w-full rounded-lg border px-3 text-sm font-normal" name="branch_id">
                    <option value="">Semua cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <button class="self-end rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Terapkan</button>
    </form>

    @if ($canManageTargets)
        <section class="mt-5 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Atur target bulanan</h2>
            <p class="mt-1 text-sm text-slate-500">Komisi diestimasi sebagai unit unik yang diserahterimakan dikali nilai komisi per unit pada periode ini.</p>

            @if ($targetSalesPeople->isEmpty())
                <p class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">Belum ada akun sales aktif pada cakupan cabang ini.</p>
            @else
                <form class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3" method="POST" action="{{ route('sales-targets.store') }}">
                    @csrf
                    <label class="text-sm font-semibold text-slate-700">Periode
                        @include('dealer.sales.performance.month-picker', ['name' => 'period', 'value' => old('period', $period), 'id' => 'performance-period-target'])
                    </label>
                    @if (auth()->user()->hasGlobalRoleScope())
                        <label class="text-sm font-semibold text-slate-700">Cabang
                            <select class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" name="branch_id" required>
                                <option value="">Pilih cabang</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id', $branchId) === (string) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <input type="hidden" name="branch_id" value="{{ $branchId }}">
                        <div class="text-sm font-semibold text-slate-700">Cabang
                            <p class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 font-normal">{{ $branches->first()?->name ?? 'Cabang belum ditentukan' }}</p>
                        </div>
                    @endif
                    <label class="text-sm font-semibold text-slate-700">Sales
                        <select class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" name="sales_person_id" required>
                            <option value="">Pilih sales</option>
                            @foreach ($targetSalesPeople as $salesPerson)
                                <option value="{{ $salesPerson->id }}" @selected((string) old('sales_person_id') === (string) $salesPerson->id)>{{ $salesPerson->name }} | {{ $salesPerson->branch?->name ?? '-' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Target unit diserahterimakan
                        <input class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" type="number" min="0" max="1000000" name="target_units" value="{{ old('target_units', 0) }}" required>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Target pendapatan (Rp)
                        <input class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" type="number" min="0" step="0.01" name="target_revenue" value="{{ old('target_revenue', 0) }}" required>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Komisi per unit (Rp)
                        <input class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" type="number" min="0" step="0.01" name="commission_per_unit" value="{{ old('commission_per_unit', 0) }}" required>
                    </label>
                    <div class="flex items-end sm:col-span-2 xl:col-span-3">
                        <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">Simpan Target & Komisi</button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    <section class="mt-5 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="p-4">Sales</th>
                        <th class="p-4">Cabang</th>
                        <th class="p-4">Unit / Target</th>
                        <th class="p-4">Pencapaian Unit</th>
                        <th class="p-4">Pendapatan / Target</th>
                        <th class="p-4">Komisi / Unit</th>
                        <th class="p-4">Estimasi Komisi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($performance as $row)
                        <tr class="border-t border-slate-100">
                            <td class="p-4 font-semibold">{{ $row['salesPerson']->name }}</td>
                            <td class="p-4">{{ $row['salesPerson']->branch?->name ?? '-' }}</td>
                            <td class="p-4">{{ number_format($row['deliveredUnits']) }} / {{ $row['target'] ? number_format($row['target']->target_units) : '-' }}</td>
                            <td class="p-4">{{ $row['unitProgress'] === null ? '-' : number_format($row['unitProgress'], 1).'%' }}</td>
                            <td class="p-4">
                                Rp {{ number_format($row['deliveredRevenue'], 0, ',', '.') }}
                                / {{ $row['target'] ? 'Rp '.number_format((float) $row['target']->target_revenue, 0, ',', '.') : '-' }}
                                @if ($row['revenueProgress'] !== null)
                                    <span class="block text-xs text-slate-500">{{ number_format($row['revenueProgress'], 1) }}%</span>
                                @endif
                            </td>
                            <td class="p-4">{{ $row['target'] ? 'Rp '.number_format((float) $row['target']->commission_per_unit, 0, ',', '.') : '-' }}</td>
                            <td class="p-4 font-semibold">Rp {{ number_format($row['estimatedCommission'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-10 text-center text-slate-400">Belum ada sales pada cakupan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t border-slate-100 p-4 text-xs text-slate-500">Hanya Sales Order berstatus diserahterimakan yang dihitung. Komisi adalah estimasi; pembayaran dan persetujuan komisi belum dicatat di sistem.</p>
    </section>
@endsection
