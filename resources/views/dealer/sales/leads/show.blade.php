<div>
    <!-- Simplicity is the essence of happiness. - Cedric Bledsoe -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Lead '.$lead->customer->name.' - Sammy MotoHub')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Lead | {{ str_replace('_', ' ', ucfirst($lead->status)) }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $lead->customer->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $lead->customer->phone }} | {{ $lead->branch->name }}</p>
        </div>
        <div class="flex gap-3">
            @if (auth()->user()->hasPermission('sales.orders.create') && ! $lead->salesOrder && ! in_array($lead->status, ['won', 'lost'], true))
                <a href="{{ route('sales.create', ['lead_id' => $lead->id]) }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Buat Sales Order</a>
            @endif
            <a href="{{ route('sales-leads.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="mt-6 grid min-h-[calc(100vh-11rem)] w-full content-start gap-5 sm:min-h-[calc(100vh-13rem)] xl:grid-cols-[minmax(0,1fr)_360px] 2xl:grid-cols-[minmax(0,2fr)_minmax(420px,1fr)]">
        <div class="grid content-start gap-5">
            <section class="grid gap-4 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2">
                <div><p class="text-xs text-slate-500">Sumber</p><p class="mt-1 font-semibold capitalize">{{ str_replace('_', ' ', $lead->source) }}</p></div>
                <div><p class="text-xs text-slate-500">Sales owner</p><p class="mt-1 font-semibold">{{ $lead->salesPerson?->name ?? 'Belum ditugaskan' }}</p></div>
                <div><p class="text-xs text-slate-500">Follow-up berikutnya</p><p class="mt-1 font-semibold">{{ $lead->next_follow_up_at?->format('d M Y H:i') ?? '-' }}</p></div>
                <div><p class="text-xs text-slate-500">Dibuat oleh</p><p class="mt-1 font-semibold">{{ $lead->createdBy?->name ?? '-' }}</p></div>
                @if ($lead->lost_reason)
                    <div class="sm:col-span-2"><p class="text-xs text-slate-500">Alasan tidak lanjut</p><p class="mt-1">{{ $lead->lost_reason }}</p></div>
                @endif
                @if ($lead->notes)
                    <div class="sm:col-span-2"><p class="text-xs text-slate-500">Catatan awal</p><p class="mt-1">{{ $lead->notes }}</p></div>
                @endif
            </section>

            @if ($lead->salesOrder)
                <section class="rounded-xl border border-orange-200 bg-orange-50 p-5">
                    <p class="text-sm font-semibold text-orange-800">Sales Order {{ $lead->salesOrder->so_number }} | {{ str_replace('_', ' ', $lead->salesOrder->status) }}</p>
                    @if (auth()->user()->hasPermission('sales.orders.view'))
                        <a class="mt-2 inline-block text-sm font-semibold text-orange-700 underline" href="{{ route('sales.show', $lead->salesOrder) }}">Buka Sales Order</a>
                    @endif
                </section>
            @endif

            <section class="rounded-xl bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="font-bold">Riwayat Follow-up</h2><span class="text-xs text-slate-500">{{ $lead->activities->count() }} aktivitas</span></div>
                <div class="mt-4 space-y-4">
                    @forelse ($lead->activities as $activity)
                        <article class="border-l-2 border-orange-300 pl-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold">{{ str_replace('_', ' ', ucfirst($activity->activity_type)) }} | {{ $activity->user?->name ?? 'System' }}</p>
                                <time class="text-xs text-slate-500">{{ $activity->happened_at->format('d M Y H:i') }}</time>
                            </div>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $activity->description }}</p>
                            @if ($activity->next_follow_up_at)
                                <p class="mt-1 text-xs text-orange-700">Follow-up: {{ $activity->next_follow_up_at->format('d M Y H:i') }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada aktivitas.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="grid content-start gap-5">
            @if (auth()->user()->hasPermission('sales.leads.manage') && ! $lead->salesOrder && ! in_array($lead->status, ['won', 'lost'], true))
                <section class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="font-bold">Perbarui Lead</h2>
                    <form class="mt-4 grid gap-3" method="POST" action="{{ route('sales-leads.update', $lead) }}">
                        @csrf
                        @method('PATCH')
                        <label class="text-sm font-semibold">Tahap
                            <select class="mt-1 h-10 w-full rounded border px-3 font-normal" name="status" required>
                                @foreach (['new', 'contacted', 'qualified', 'lost'] as $status)
                                    <option value="{{ $status }}" @selected(old('status', $lead->status) === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                                @endforeach
                            </select>
                        </label>
                        @if (auth()->user()->isSalesManager())
                            <label class="text-sm font-semibold">Sales owner
                                <select class="mt-1 h-10 w-full rounded border px-3 font-normal" name="sales_person_id" required>
                                    @foreach ($salesPeople as $salesPerson)
                                        <option value="{{ $salesPerson->id }}" @selected(old('sales_person_id', $lead->sales_person_id) == $salesPerson->id)>{{ $salesPerson->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                        <label class="text-sm font-semibold">Jadwal follow-up
                            <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="datetime-local" name="next_follow_up_at" value="{{ old('next_follow_up_at', $lead->next_follow_up_at?->format('Y-m-d\TH:i')) }}">
                        </label>
                        <label class="text-sm font-semibold">Alasan lost (jika tidak lanjut)
                            <textarea class="mt-1 min-h-20 w-full rounded border p-3 font-normal" name="lost_reason">{{ old('lost_reason', $lead->lost_reason) }}</textarea>
                        </label>
                        <button class="rounded-lg border px-4 py-2 text-sm font-semibold">Simpan Perubahan</button>
                    </form>
                </section>

                <section class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="font-bold">Catat Follow-up</h2>
                    <form class="mt-4 grid gap-3" method="POST" action="{{ route('sales-leads.activities.store', $lead) }}">
                        @csrf
                        <label class="text-sm font-semibold">Jenis
                            <select class="mt-1 h-10 w-full rounded border px-3 font-normal" name="activity_type" required>
                                <option value="call">Telepon</option><option value="meeting">Pertemuan</option><option value="follow_up">Follow-up</option><option value="note">Catatan</option>
                            </select>
                        </label>
                        <label class="text-sm font-semibold">Catatan hasil
                            <textarea class="mt-1 min-h-24 w-full rounded border p-3 font-normal" name="description" required></textarea>
                        </label>
                        <label class="text-sm font-semibold">Jadwal follow-up berikutnya
                            <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="datetime-local" name="next_follow_up_at">
                        </label>
                        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Simpan Aktivitas</button>
                    </form>
                </section>
            @endif
        </aside>
    </div>
@endsection
