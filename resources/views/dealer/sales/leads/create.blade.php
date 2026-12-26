<div>
    <!-- Simplicity is an acquired taste. - Katharine Gerould -->
</div>
@extends('dealer.layouts.app')

@section('title', 'Lead Baru - Sammy MotoHub')

@section('content')
    <div>
        <p class="text-sm text-slate-500">Catat prospek dan penanggung jawab sales</p>
        <h1 class="mt-1 text-2xl font-bold">Lead Baru</h1>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form class="mt-6 grid min-h-[calc(100vh-11rem)] w-full content-start gap-5 rounded-xl bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8 md:grid-cols-2 2xl:grid-cols-3" method="POST" action="{{ route('sales-leads.store') }}">
        @csrf
        <label class="text-sm font-semibold">Nama customer
            <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="name" value="{{ old('name') }}" required>
        </label>
        <label class="text-sm font-semibold">Nomor telepon
            <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="phone" value="{{ old('phone') }}" required>
        </label>
        <label class="text-sm font-semibold">Email
            <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="email" name="email" value="{{ old('email') }}">
        </label>
        <label class="text-sm font-semibold">Nomor identitas
            <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="identity_number" value="{{ old('identity_number') }}">
        </label>
        <label class="text-sm font-semibold">Sumber lead
            <select class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="source" required>
                <option value="walk_in" @selected(old('source', 'walk_in') === 'walk_in')>Walk-in customer</option>
                <option value="sales_proposal" @selected(old('source') === 'sales_proposal')>Penawaran sales</option>
            </select>
        </label>
        <label class="text-sm font-semibold">Cabang
            @if (auth()->user()->hasGlobalRoleScope())
                <select class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="branch_id" required>
                    <option value="">Pilih cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            @else
                <input type="hidden" name="branch_id" value="{{ auth()->user()->branch_id }}">
                <span class="mt-1 block rounded-lg border bg-slate-50 px-3 py-2.5 font-normal">{{ $branches->first()?->name ?? 'Cabang belum ditentukan' }}</span>
            @endif
        </label>
        @if (auth()->user()->isSalesManager())
            <label class="text-sm font-semibold">Sales penanggung jawab
                <select class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="sales_person_id" required>
                    <option value="">Pilih sales</option>
                    @foreach ($salesPeople as $salesPerson)
                        <option value="{{ $salesPerson->id }}" @selected(old('sales_person_id') == $salesPerson->id)>{{ $salesPerson->name }} | {{ $salesPerson->branch?->name }}</option>
                    @endforeach
                </select>
            </label>
        @else
            <label class="text-sm font-semibold">Sales penanggung jawab
                <input class="mt-1 h-11 w-full rounded-lg border bg-slate-50 px-3 font-normal" value="{{ auth()->user()->name }}" disabled>
            </label>
        @endif
        <label class="text-sm font-semibold">Jadwal follow-up berikutnya
            <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="datetime-local" name="next_follow_up_at" value="{{ old('next_follow_up_at') }}">
        </label>
        <label class="text-sm font-semibold md:col-span-2 2xl:col-span-3">Alamat
            <textarea class="mt-1 min-h-20 w-full rounded-lg border p-3 font-normal" name="address">{{ old('address') }}</textarea>
        </label>
        <label class="text-sm font-semibold md:col-span-2 2xl:col-span-3">Catatan awal
            <textarea class="mt-1 min-h-20 w-full rounded-lg border p-3 font-normal" name="notes">{{ old('notes') }}</textarea>
        </label>
        <div class="flex items-start gap-3 md:col-span-2 2xl:col-span-3">
            <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan Lead</button>
            <a href="{{ route('sales-leads.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Batal</a>
        </div>
    </form>
@endsection
