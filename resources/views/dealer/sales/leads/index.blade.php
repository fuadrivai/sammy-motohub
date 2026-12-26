<div>
    <!-- Knowing is not enough; we must apply. Being willing is not enough; we must do. - Leonardo da Vinci -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Leads Sales - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Prospek, pemilik, dan tindak lanjut</p>
            <h1 class="mt-1 text-2xl font-bold">Leads Sales</h1>
        </div>
        @if (auth()->user()->hasPermission('sales.leads.manage'))
            <a href="{{ route('sales-leads.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Lead Baru</a>
        @endif
    </div>

    <form class="mt-6 grid gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4" method="GET">
        <input class="h-10 rounded-lg border px-3 text-sm" name="search" value="{{ request('search') }}" placeholder="Cari customer / telepon">
        <select class="h-10 rounded-lg border px-3 text-sm" name="status">
            <option value="">Semua status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
            @endforeach
        </select>
        @if (auth()->user()->hasGlobalRoleScope())
            <select class="h-10 rounded-lg border px-3 text-sm" name="branch_id">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        @endif
        <button class="rounded-lg border px-4 py-2 text-sm font-semibold">Filter</button>
    </form>

    <section class="mt-5 overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-400">
                    <tr><th class="p-4">Customer</th><th class="p-4">Sumber</th><th class="p-4">Sales</th><th class="p-4">Cabang</th><th class="p-4">Tahap</th><th class="p-4">Follow-up</th><th class="p-4"></th></tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr class="border-t">
                            <td class="p-4"><p class="font-semibold">{{ $lead->customer->name }}</p><p class="text-xs text-slate-500">{{ $lead->customer->phone }}</p></td>
                            <td class="p-4 capitalize">{{ str_replace('_', ' ', $lead->source) }}</td>
                            <td class="p-4">{{ $lead->salesPerson?->name ?? 'Belum ditugaskan' }}</td>
                            <td class="p-4">{{ $lead->branch->name }}</td>
                            <td class="p-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold">{{ str_replace('_', ' ', ucfirst($lead->status)) }}</span></td>
                            <td class="p-4">{{ $lead->next_follow_up_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="p-4"><a class="rounded border border-orange-200 px-3 py-2 text-xs font-semibold text-orange-600" href="{{ route('sales-leads.show', $lead) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-10 text-center text-slate-400">Belum ada lead untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $leads->links() }}</div>
    </section>
@endsection
