@php($brand=$brand ?? new \App\Models\Brand())
<form class="mt-6 max-w-xl rounded-xl bg-white p-6 shadow-sm" method="POST" action="{{ $brand->exists ? route('brands.update',$brand) : route('brands.store') }}">@csrf @if($brand->exists) @method('PUT') @endif
<label class="block text-sm font-semibold">Kode<input class="mt-2 h-11 w-full rounded border px-3" name="code" value="{{ old('code',$brand->code) }}" required></label>
<label class="mt-4 block text-sm font-semibold">Nama<input class="mt-2 h-11 w-full rounded border px-3" name="name" value="{{ old('name',$brand->name) }}" required></label>
@if($errors->any())<div class="mt-4 text-sm text-red-600">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div class="mt-6 flex gap-3"><button class="rounded bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">Simpan</button><a class="rounded border px-4 py-2.5 text-sm" href="{{ route('brands.index') }}">Batal</a></div></form>
