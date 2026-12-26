@php
    $isSelf = $user && auth()->user()->is($user);
    $selectedRole = old('role', $user?->role ?? request('role', array_key_first($roleOptions)));
    $selectedBranchId = old('branch_id', $user?->branch_id ?? auth()->user()->branch_id);
@endphp

<form class="grid gap-5 sm:grid-cols-2 2xl:grid-cols-3" method="POST" action="{{ $action }}">
    @csrf
    @if ($user)
        @method('PUT')
    @endif

    <label class="text-sm font-semibold">Nama
        <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="name" value="{{ old('name', $user?->name) }}" autocomplete="name" required>
    </label>
    <label class="text-sm font-semibold">Email
        <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="email" name="email" value="{{ old('email', $user?->email) }}" autocomplete="email" required>
    </label>

    @if ($isSelf)
        <div class="text-sm font-semibold">Role
            <p class="mt-1 rounded-lg border bg-slate-50 px-3 py-3 font-normal">{{ $user->roleLabel() }} (akun sendiri tidak dapat mengganti role)</p>
        </div>
    @else
        <label class="text-sm font-semibold">Role
            <select class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="role" required>
                @foreach ($roleOptions as $role => $label)
                    <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="mt-1 block text-xs font-normal text-slate-500">Role dengan cakupan cabang atau data sendiri wajib ditempatkan pada satu cabang.</span>
        </label>
    @endif

    @if (auth()->user()->isBranchAdmin())
        <div class="text-sm font-semibold">Cabang
            <p class="mt-1 rounded-lg border bg-slate-50 px-3 py-3 font-normal">{{ $branches->first()?->name ?? 'Cabang belum ditentukan' }}</p>
            <input type="hidden" name="branch_id" value="{{ auth()->user()->branch_id }}">
        </div>
    @elseif ($isSelf)
        <div class="text-sm font-semibold">Cabang
            <p class="mt-1 rounded-lg border bg-slate-50 px-3 py-3 font-normal">{{ $user->branch?->name ?? 'Semua cabang' }}</p>
        </div>
    @else
        <label class="text-sm font-semibold">Cabang
            <select class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" name="branch_id">
                <option value="">Tidak ditetapkan</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($selectedBranchId == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <span class="mt-1 block text-xs font-normal text-slate-500">Wajib untuk role Admin Cabang dan Sales.</span>
        </label>
    @endif

    <label class="text-sm font-semibold sm:col-span-2 2xl:col-span-3">Password {{ $user ? '(kosongkan jika tidak diubah)' : '' }}
        <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="password" name="password" autocomplete="new-password" @required(! $user) minlength="8">
    </label>
    <label class="text-sm font-semibold sm:col-span-2 2xl:col-span-3">Konfirmasi password
        <input class="mt-1 h-11 w-full rounded-lg border px-3 font-normal" type="password" name="password_confirmation" autocomplete="new-password" @required(! $user) minlength="8">
    </label>

    <div class="flex gap-3 sm:col-span-2 2xl:col-span-3">
        <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">{{ $submitLabel }}</button>
        <a href="{{ route('users.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Batal</a>
    </div>
</form>
