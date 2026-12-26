@extends('dealer.layouts.app')

@section('title', 'Dashboard - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Ringkasan operasional dealer</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1>
        </div>
        @if (auth()->user()->hasPermission('inventory.manage'))
            <a href="{{ route('motorcycles.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-600">
                + Tambah Unit
            </a>
        @endif
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="grid h-11 w-11 place-items-center rounded-lg bg-orange-50 text-orange-500">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="5" cy="17" r="3"/><circle cx="19" cy="17" r="3"/><path d="M8 17h8l-4-6H8l3-4h4l3 4"/><path d="m8 17 3-6"/></svg>
                </div>
                <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-600">Aktif</span>
            </div>
            <p class="mt-5 text-sm text-slate-500">Total Unit</p>
            <p class="mt-1 text-3xl font-bold">{{ number_format($motorcycles) }}</p>
        </div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="grid h-11 w-11 place-items-center rounded-lg bg-emerald-50 text-emerald-500">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 6 9 17l-5-5"/></svg>
                </div>
            </div>
            <p class="mt-5 text-sm text-slate-500">Unit Tersedia</p>
            <p class="mt-1 text-3xl font-bold">{{ number_format($availableMotorcycles) }}</p>
        </div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="grid h-11 w-11 place-items-center rounded-lg bg-blue-50 text-blue-500">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 21V8l9-5 9 5v13"/><path d="M7 21v-8h10v8"/></svg>
                </div>
            </div>
            <p class="mt-5 text-sm text-slate-500">Cabang Aktif</p>
            <p class="mt-1 text-3xl font-bold">{{ number_format($branches) }}</p>
        </div>
        <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="grid h-11 w-11 place-items-center rounded-lg bg-violet-50 text-violet-500">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 3h18v18H3z"/><path d="M7 15h3v3H7zM14 11h3v7h-3z"/></svg>
                </div>
            </div>
            <p class="mt-5 text-sm text-slate-500">Lokasi Aktif</p>
            <p class="mt-1 text-3xl font-bold">{{ number_format($locations) }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(280px,.7fr)]">
        <section class="rounded-xl border border-slate-100 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 p-5">
                <div>
                    <h2 class="font-bold">Pergerakan Stok</h2>
                    <p class="mt-1 text-xs text-slate-400">Ringkasan 7 hari terakhir</p>
                </div>
                <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-500">7 Hari</button>
            </div>
            <div class="grid h-72 grid-cols-7 items-end gap-3 px-5 pb-6 pt-8" aria-label="Grafik pergerakan stok">
                @foreach ([42,68,51,78,64,88,72] as $index => $height)
                    <div class="flex h-full flex-col justify-end gap-2">
                        <div class="w-full rounded-t-md bg-orange-400" style="height: {{ $height }}%"></div>
                        <span class="text-center text-[10px] text-slate-400">{{ ['Sen','Sel','Rab','Kam','Jum','Sab','Min'][$index] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <h2 class="font-bold">Status Inventori</h2>
            <p class="mt-1 text-xs text-slate-400">Distribusi unit saat ini</p>
            <div class="mx-auto mt-8 grid h-36 w-36 place-items-center rounded-full bg-[conic-gradient(#f97316_0_72%,#22c55e_72%_88%,#94a3b8_88%_100%)]">
                <div class="grid h-24 w-24 place-items-center rounded-full bg-white text-center">
                    <div><span class="block text-2xl font-bold">{{ $motorcycles }}</span><span class="text-xs text-slate-400">Unit</span></div>
                </div>
            </div>
            <div class="mt-8 space-y-3 text-sm">
                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full bg-orange-500"></i>Tersedia</span><strong>{{ $availableMotorcycles }}</strong></div>
                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full bg-emerald-500"></i>Terjual</span><strong>0</strong></div>
                <div class="flex items-center justify-between"><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full bg-slate-400"></i>Status lain</span><strong>{{ max($motorcycles - $availableMotorcycles, 0) }}</strong></div>
            </div>
        </section>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 p-5">
            <div>
                <h2 class="font-bold">Unit Terbaru</h2>
                <p class="mt-1 text-xs text-slate-400">Pencatatan inventori terbaru</p>
            </div>
            @if (auth()->user()->hasPermission('inventory.manage'))
                <a href="{{ route('motorcycles.index') }}" class="text-sm font-semibold text-orange-500">Lihat semua</a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-400">
                    <tr><th class="px-5 py-3 font-semibold">Kode Unit</th><th class="px-5 py-3 font-semibold">Motor</th><th class="px-5 py-3 font-semibold">Lokasi</th><th class="px-5 py-3 font-semibold">Kondisi</th><th class="px-5 py-3 font-semibold">Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($recentMotorcycles as $motorcycle)
                        <tr class="border-t border-slate-100">
                            <td class="px-5 py-4">
                                @if (auth()->user()->hasPermission('inventory.manage'))
                                    <a class="font-semibold text-orange-600" href="{{ route('motorcycles.show', $motorcycle) }}">{{ $motorcycle->stock_code }}</a>
                                @else
                                    <span class="font-semibold">{{ $motorcycle->stock_code }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">{{ $motorcycle->motorcycleModel->brand->name }} {{ $motorcycle->motorcycleModel->name }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $motorcycle->location?->name ?? '-' }}</td>
                            <td class="px-5 py-4 capitalize">{{ $motorcycle->condition }}</td>
                            <td class="px-5 py-4"><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-600">{{ $motorcycle->stock_status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada unit motor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
