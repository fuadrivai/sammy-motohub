@extends('dealer.layouts.app')
@section('title','Master Model')
@section('content')
<div class="flex items-end justify-between"><div><p class="text-sm text-slate-500">Master model per brand</p><h1 class="text-2xl font-bold">Model Motor</h1></div>@if(auth()->user()->hasPermission('motorcycle-masters.manage'))<a href="{{ route('motorcycle-models.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Tambah Model</a>@endif</div>
<section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Brand</th><th class="p-4 text-left">Kode</th><th class="p-4 text-left">Nama</th><th class="p-4 text-left">Aksi</th></tr></thead><tbody>
@forelse($motorcycleModels as $model)<tr class="border-t"><td class="p-4">{{ $model->brand->name }}</td><td class="p-4 font-semibold text-orange-600">{{ $model->code }}</td><td class="p-4">{{ $model->name }}</td><td class="p-4"><a class="mr-3 text-blue-600" href="{{ route('motorcycle-models.show',$model) }}">Detail</a>@if(auth()->user()->hasPermission('motorcycle-masters.manage'))<a class="text-orange-600" href="{{ route('motorcycle-models.edit',$model) }}">Edit</a>@endif</td></tr>@empty<tr><td colspan="4" class="p-8 text-center text-slate-400">Belum ada model.</td></tr>@endforelse
</tbody></table><div class="p-4">{{ $motorcycleModels->links() }}</div></section>
@endsection
