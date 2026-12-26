@php($branch = $branch ?? new \App\Models\Branch())
<form class="mt-6 grid min-h-[calc(100vh-11rem)] w-full content-start gap-5 rounded-xl border border-slate-100 bg-white p-4 shadow-sm sm:min-h-[calc(100vh-13rem)] sm:p-8 md:grid-cols-2 2xl:grid-cols-3" method="POST" action="{{ $branch->exists ? route('branches.update', $branch) : route('branches.store') }}">
    @csrf
    @if ($branch->exists)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 md:col-span-2 2xl:col-span-3">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <div class="grid gap-5 md:col-span-2 md:grid-cols-2 2xl:col-span-3 2xl:grid-cols-3">
        <label class="block text-sm font-semibold text-slate-700">
            Kode Cabang
            <input class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" name="code" value="{{ old('code', $branch->code) }}" required>
        </label>
        <label class="block text-sm font-semibold text-slate-700">
            Nama Cabang
            <input class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" name="name" value="{{ old('name', $branch->name) }}" required>
        </label>
        <label class="block text-sm font-semibold text-slate-700 md:col-span-2 2xl:col-span-3">
            Alamat
            <textarea class="mt-2 min-h-28 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" name="address">{{ old('address', $branch->address) }}</textarea>
        </label>
        <label class="block text-sm font-semibold text-slate-700">
            Status
            <select class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3 outline-none focus:border-orange-500" name="is_active" required>
                <option value="1" @selected((string) old('is_active', $branch->exists ? (int) $branch->is_active : 1) === '1')>Aktif</option>
                <option value="0" @selected((string) old('is_active', $branch->exists ? (int) $branch->is_active : 1) === '0')>Nonaktif</option>
            </select>
        </label>
    </div>

    <div class="mt-6 flex items-start gap-3 md:col-span-2 2xl:col-span-3">
        <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600" type="submit">Simpan</button>
        <a class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600" href="{{ route('branches.index') }}">Batal</a>
    </div>
</form>
