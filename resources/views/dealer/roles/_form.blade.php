<div>
    <!-- We must ship. - Taylor Otwell -->
</div>
@php
    $selectedPermissions = old('permissions', $role?->permissions->pluck('id')->all() ?? []);
@endphp

<form class="min-h-[calc(100vh-11rem)] w-full space-y-6 sm:min-h-[calc(100vh-13rem)]" method="POST" action="{{ $action }}">
    @csrf
    @if ($role)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Nama role
                <input class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" name="name" value="{{ old('name', $role?->name) }}" maxlength="100" required>
                @error('name')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
            </label>

            @if ($role)
                <div class="text-sm font-semibold text-slate-700">Cakupan akses
                    <p class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 font-normal">{{ $scopes[$role->scope] }}</p>
                </div>
            @else
                <label class="text-sm font-semibold text-slate-700">Cakupan akses
                    <select class="mt-1 h-11 w-full rounded-lg border border-slate-200 px-3 font-normal" name="scope" required>
                        @foreach ($scopes as $scope => $label)
                            <option value="{{ $scope }}" @selected(old('scope') === $scope)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('scope')<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
            @endif
        </div>
    </section>

    <section class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <div>
            <h2 class="font-bold text-slate-900">Permission</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih fitur yang dapat diakses role ini. Batas cakupan setiap permission wajib dipenuhi.</p>
        </div>
        @error('permissions')<p class="mt-3 text-sm text-red-600">{{ $message }}</p>@enderror
        <div class="mt-4 grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
            @foreach ($permissionGroups as $module => $permissions)
                <fieldset class="rounded-lg border border-slate-200 p-4">
                    <legend class="px-1 text-sm font-bold text-slate-700">{{ $module }}</legend>
                    <div class="mt-2 space-y-3">
                        @foreach ($permissions as $permission)
                            <label class="flex items-start gap-3 text-sm">
                                <input class="mt-1 rounded border-slate-300 text-orange-500 focus:ring-orange-500" type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id, $selectedPermissions))>
                                <span>
                                    <span class="block font-medium text-slate-800">{{ $permission->name }}</span>
                                    <span class="block text-xs text-slate-500">Minimum cakupan: {{ $scopes[$permission->minimum_scope] ?? $permission->minimum_scope }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
    </section>

    <div class="flex gap-3">
        <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">{{ $submitLabel }}</button>
        <a href="{{ route('roles.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
    </div>
</form>
