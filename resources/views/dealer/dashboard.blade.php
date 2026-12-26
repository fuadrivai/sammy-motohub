@extends('dealer.layouts.app')

@section('title', 'Dashboard - Sammy MotoHub')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Ringkasan operasional dealer</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $selectedBranchName ?? 'Semua cabang' }} &middot; Bulan {{ $monthLabel }}
            </p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            @if ($canFilterBranches)
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-end gap-2">
                    <label class="text-sm font-medium text-slate-600">
                        Filter cabang
                        <select name="branch_id" class="mt-1 h-10 min-w-48 rounded-lg border border-slate-200 bg-white px-3 text-sm">
                            <option value="">Semua cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-700">Terapkan</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('inventory.manage'))
                <a href="{{ route('motorcycles.create') }}" class="inline-flex h-10 items-center rounded-lg bg-orange-500 px-4 text-sm font-semibold text-white shadow-sm hover:bg-orange-600">
                    + Tambah Unit
                </a>
            @endif
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Terjual bulan ini</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($salesUnits) }} <span class="text-base font-medium text-slate-500">unit</span></p>
            <p class="mt-2 text-xs text-slate-400">Berdasarkan serah-terima selesai</p>
        </article>
        <article class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Omzet bulan ini</p>
            <p class="mt-3 text-2xl font-bold text-slate-900">Rp {{ number_format($salesRevenue, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-slate-400">Dari penjualan yang sudah diserahkan</p>
        </article>
        <article class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Stok aktif</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($inventorySummary['total']) }} <span class="text-base font-medium text-slate-500">unit</span></p>
            <p class="mt-2 text-xs text-slate-400">Tersedia, dipesan, dan dalam perjalanan</p>
        </article>
        <article class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Target cabang</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">{{ number_format($targetUnits) }} <span class="text-base font-medium text-slate-500">unit</span></p>
            <p class="mt-2 text-xs text-slate-400">
                @if ($hasTargets)
                    {{ number_format($targetUnitsProgress ?? 0, 1, ',', '.') }}% tercapai &middot; Rp {{ number_format($targetRevenue, 0, ',', '.') }}
                @else
                    Belum ada target untuk bulan ini
                @endif
            </p>
        </article>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.3fr)_minmax(320px,.7fr)]">
        <section class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-900">Pencapaian target</h2>
                    <p class="mt-1 text-sm text-slate-500">Realisasi penjualan bulan {{ $monthLabel }}</p>
                </div>
                @if ($hasTargets)
                    <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700">Target bulan berjalan</span>
                @endif
            </div>
            @if ($hasTargets)
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <div class="flex justify-between gap-3 text-sm">
                            <span class="text-slate-500">Unit</span>
                            <strong class="text-slate-900">{{ number_format($salesUnits) }} / {{ number_format($targetUnits) }}</strong>
                        </div>
                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-orange-500" style="width: {{ min($targetUnitsProgress ?? 0, 100) }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">{{ number_format($targetUnitsProgress ?? 0, 1, ',', '.') }}% tercapai</p>
                    </div>
                    <div>
                        <div class="flex justify-between gap-3 text-sm">
                            <span class="text-slate-500">Omzet</span>
                            <strong class="text-right text-slate-900">Rp {{ number_format($salesRevenue, 0, ',', '.') }} / Rp {{ number_format($targetRevenue, 0, ',', '.') }}</strong>
                        </div>
                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ min($targetRevenueProgress ?? 0, 100) }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">{{ number_format($targetRevenueProgress ?? 0, 1, ',', '.') }}% tercapai</p>
                    </div>
                </div>

                @if ($canFilterBranches && $branchId === null)
                    <div class="mt-6 overflow-x-auto">
                        <table class="w-full min-w-[560px] text-left text-sm">
                            <thead class="border-y border-slate-100 text-xs uppercase tracking-wide text-slate-400">
                                <tr>
                                    <th class="py-3 pr-4 font-semibold">Cabang</th>
                                    <th class="px-4 py-3 font-semibold">Unit</th>
                                    <th class="px-4 py-3 font-semibold">Omzet</th>
                                    <th class="py-3 pl-4 text-right font-semibold">Progres Unit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($branchTargets as $row)
                                    <tr class="border-b border-slate-50 last:border-0">
                                        <td class="py-3 pr-4 font-semibold text-slate-800">{{ $row['branch']->name }}</td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ number_format($row['salesUnits']) }} / {{ $row['hasTarget'] ? number_format($row['targetUnits']) : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">
                                            Rp {{ number_format($row['salesRevenue'], 0, ',', '.') }}
                                            <span class="text-slate-400">/ {{ $row['hasTarget'] ? 'Rp '.number_format($row['targetRevenue'], 0, ',', '.') : '-' }}</span>
                                        </td>
                                        <td class="py-3 pl-4 text-right font-semibold text-slate-700">
                                            {{ $row['hasTarget'] ? number_format($row['unitProgress'] ?? 0, 1, ',', '.').'%' : 'Belum diatur' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @else
                <div class="mt-6 rounded-lg bg-slate-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-slate-700">Target cabang belum diatur</p>
                    <p class="mt-1 text-sm text-slate-500">Target bulan ini akan tampil setelah dibuat.</p>
                </div>
            @endif
        </section>

        <section class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Status inventori</h2>
            <p class="mt-1 text-sm text-slate-500">Distribusi stok aktif saat ini</p>
            @php($stockTotal = max($inventorySummary['total'], 1))
            <div class="mt-6 space-y-4">
                @foreach ([
                    ['label' => 'Tersedia', 'count' => $inventorySummary['available'], 'color' => 'bg-emerald-500'],
                    ['label' => 'Dipesan', 'count' => $inventorySummary['reserved'], 'color' => 'bg-orange-500'],
                    ['label' => 'Dalam perjalanan', 'count' => $inventorySummary['transit'], 'color' => 'bg-blue-500'],
                ] as $status)
                    <div>
                        <div class="mb-1.5 flex justify-between text-sm">
                            <span class="text-slate-600">{{ $status['label'] }}</span>
                            <strong class="text-slate-900">{{ number_format($status['count']) }}</strong>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $status['color'] }}" style="width: {{ min($status['count'] / $stockTotal * 100, 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
            <div>
                <h2 class="font-bold text-slate-900">FIFO - stok terlama</h2>
                <p class="mt-1 text-sm text-slate-500">Lima unit tersedia atau dipesan dengan tanggal kedatangan paling lama</p>
            </div>
            @if (auth()->user()->hasPermission('inventory.manage'))
                <a href="{{ route('motorcycle-fifo') }}" class="text-sm font-semibold text-orange-600 hover:text-orange-700">Lihat FIFO</a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Kode unit</th>
                        <th class="px-5 py-3 font-semibold">Motor</th>
                        <th class="px-5 py-3 font-semibold">Cabang / lokasi</th>
                        <th class="px-5 py-3 font-semibold">Tanggal datang</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fifoMotorcycles as $motorcycle)
                        <tr class="border-t border-slate-100">
                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $motorcycle->stock_code }}</td>
                            <td class="px-5 py-4 text-slate-700">{{ $motorcycle->motorcycleModel->brand->name }} {{ $motorcycle->motorcycleModel->name }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $motorcycle->location?->branch?->name ?? '-' }} / {{ $motorcycle->location?->name ?? '-' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $motorcycle->arrival_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $motorcycle->stock_status === 'reserved' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $motorcycle->stock_status === 'reserved' ? 'Dipesan' : 'Tersedia' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Tidak ada stok tersedia atau dipesan untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
