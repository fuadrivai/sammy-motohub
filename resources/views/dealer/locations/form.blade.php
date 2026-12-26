@php($location = $location ?? new \App\Models\Location())
<form class="mt-6 max-w-3xl rounded-xl border border-slate-100 bg-white p-6 shadow-sm" method="POST" action="{{ $location->exists ? route('locations.update', $location) : route('locations.store') }}">
    @csrf
    @if ($location->exists) @method('PUT') @endif
    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif
    <div class="grid gap-5 md:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700">Cabang
            <select class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3" name="branch_id" required>
                <option value="">Pilih cabang</option>
                @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected((string) old('branch_id', $location->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>@endforeach
            </select>
        </label>
        <label class="block text-sm font-semibold text-slate-700">Kode Lokasi
            <input class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3" name="code" value="{{ old('code', $location->code) }}" required>
        </label>
        <label class="block text-sm font-semibold text-slate-700 md:col-span-2">Nama Lokasi
            <input class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3" name="name" value="{{ old('name', $location->name) }}" required>
        </label>
        <label class="block text-sm font-semibold text-slate-700">Tipe
            <select class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3" name="type" required>
                @foreach (['warehouse' => 'Warehouse', 'branch' => 'Branch', 'showroom' => 'Showroom', 'workshop' => 'Workshop'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $location->type ?? 'warehouse') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-semibold text-slate-700">Status
            <select class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3" name="is_active" required>
                <option value="1" @selected((string) old('is_active', $location->exists ? (int) $location->is_active : 1) === '1')>Aktif</option>
                <option value="0" @selected((string) old('is_active', $location->exists ? (int) $location->is_active : 1) === '0')>Nonaktif</option>
            </select>
        </label>
    </div>
    <div class="mt-6 flex gap-3"><button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white" type="submit">Simpan</button><a class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600" href="{{ route('locations.index') }}">Batal</a></div>
</form>
