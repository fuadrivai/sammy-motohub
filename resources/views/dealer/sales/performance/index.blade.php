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

    @if ($canManageBranchTargets)
        <section class="mt-5 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Tetapkan target cabang</h2>
            <p class="mt-1 text-sm text-slate-500">Target cabang menjadi batas gabungan target unit dan omzet yang dapat dialokasikan kepada sales.</p>
            <form class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" method="POST" action="{{ route('sales-branch-targets.store') }}">
                @csrf
                <label class="text-sm font-semibold text-slate-700">Periode
                    @include('dealer.sales.performance.month-picker', ['name' => 'period', 'value' => old('period', $period), 'id' => 'performance-period-branch-target'])
                </label>
                <label class="text-sm font-semibold text-slate-700">Cabang
                    <select class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" name="branch_id" required>
                        <option value="">Pilih cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $branchId) === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Target unit diserahterimakan
                    <input class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" type="number" min="0" max="1000000" name="target_units" value="{{ old('target_units', $currentBranchTarget?->target_units ?? 0) }}" required>
                </label>
                <label class="text-sm font-semibold text-slate-700">Target pendapatan (Rp)
                    <input class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" type="number" min="0" step="0.01" name="target_revenue" value="{{ old('target_revenue', $currentBranchTarget?->target_revenue ?? 0) }}" required>
                </label>
                <div class="sm:col-span-2 xl:col-span-4">
                    <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">Simpan Target Cabang</button>
                </div>
            </form>
        </section>
    @endif

    @if ($canViewBranchSummary)
        <section class="mt-5 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5">
            <h2 class="font-bold text-slate-900">Target dan alokasi per cabang</h2>
            <p class="mt-1 text-sm text-slate-500">Alokasi sales tidak berubah otomatis saat target cabang diperbarui. Periksa sisa dan status untuk mengetahui apakah pembagian target perlu disesuaikan.</p>
            <div class="mt-4 rounded-lg bg-orange-50 p-4 text-sm text-slate-700">
                <p class="font-semibold text-slate-900">Cara membaca alokasi</p>
                <ul class="mt-2 space-y-1.5">
                    <li><strong>Target cabang</strong> adalah batas total unit dan omzet yang ditetapkan untuk satu cabang.</li>
                    <li><strong>Total target sales</strong> adalah hasil penjumlahan target semua sales di cabang itu untuk periode yang dipilih.</li>
                    <li><strong>Sisa = Target cabang − Total target sales.</strong> Sisa positif berarti masih bisa dibagikan; sisa nol berarti pas habis.</li>
                    <li><strong>Status “Sesuai target”</strong> berarti sisa unit dan omzet tidak negatif. Jika salah satunya negatif, alokasi sales perlu dikurangi.</li>
                </ul>
                <div class="mt-3 rounded-md bg-white p-3">
                    <p class="font-semibold text-slate-900">Contoh dari data simulasi Bumi Indah</p>
                    <p class="mt-1">Unit: target cabang <strong>36</strong> − target semua sales <strong>30</strong> = <strong>sisa 6 unit</strong>.</p>
                    <p class="mt-1">Omzet: <strong>Rp 293.300.000</strong> − <strong>Rp 272.300.000</strong> = <strong>sisa Rp 21.000.000</strong>.</p>
                    <p class="mt-1 text-slate-600">Artinya, cabang masih bisa membagikan target 6 unit dan Rp 21.000.000 kepada sales. Angka ini adalah target yang dibagikan, bukan penjualan yang sudah terjadi.</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="p-4">Cabang</th>
                        <th class="p-4">Target cabang (unit)</th>
                        <th class="p-4">Total target sales (unit)</th>
                        <th class="p-4">Sisa unit</th>
                        <th class="p-4">Target cabang (omzet)</th>
                        <th class="p-4">Total target sales (omzet)</th>
                        <th class="p-4">Sisa omzet</th>
                        <th class="p-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branchSummary as $row)
                        <tr class="border-t border-slate-100">
                            <td class="p-4 font-semibold">{{ $row['branch']->name }}</td>
                            <td class="p-4">{{ $row['target'] ? number_format($row['target']->target_units) : '-' }}</td>
                            <td class="p-4">{{ number_format($row['allocatedUnits']) }}</td>
                            <td class="p-4">{{ $row['target'] ? number_format($row['remainingUnits']) : '-' }}</td>
                            <td class="p-4">{{ $row['target'] ? 'Rp '.number_format((float) $row['target']->target_revenue, 0, ',', '.') : '-' }}</td>
                            <td class="p-4">Rp {{ number_format($row['allocatedRevenue'], 0, ',', '.') }}</td>
                            <td class="p-4">{{ $row['target'] ? 'Rp '.number_format($row['remainingRevenue'], 0, ',', '.') : '-' }}</td>
                            <td class="p-4">
                                @if (! $row['target'])
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Target belum ditetapkan</span>
                                @elseif ($row['overAllocated'])
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Alokasi perlu disesuaikan</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Sesuai target</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-10 text-center text-slate-400">Tidak ada cabang pada cakupan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </section>
    @endif

    @if ($canAllocateSalesTargets)
        <section class="mt-5 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Bagikan target cabang ke sales</h2>
            <p class="mt-1 text-sm text-slate-500">Total target sales tidak boleh ditambah melewati target unit atau omzet cabang. Pengurangan alokasi tetap dapat dilakukan jika target cabang diturunkan.</p>

            @if (! $currentBranchTarget)
                <p class="mt-4 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">Target cabang untuk periode ini belum ditetapkan oleh superadmin, director, atau owner.</p>
            @elseif ($targetSalesPeople->isEmpty())
                <p class="mt-4 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">Belum ada akun sales aktif pada cakupan cabang ini.</p>
            @else
                <form class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3" method="POST" action="{{ route('sales-targets.store') }}">
                    @csrf
                    <label class="text-sm font-semibold text-slate-700">Periode
                        @include('dealer.sales.performance.month-picker', ['name' => 'period', 'value' => old('period', $period), 'id' => 'performance-period-target'])
                    </label>
                    <input type="hidden" name="branch_id" value="{{ $branchId }}">
                    <div class="text-sm font-semibold text-slate-700">Cabang
                        <p class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 font-normal">{{ $branches->first()?->name ?? 'Cabang belum ditentukan' }}</p>
                    </div>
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
