@extends('dealer.layouts.app')
@section('title','Master Brand - Sammy MotoHub')
@section('content')
<div class="flex items-end justify-between"><div><p class="text-sm text-slate-500">Master identitas motor</p><h1 class="text-2xl font-bold">Brand</h1></div>@if(auth()->user()->hasPermission('motorcycle-masters.manage'))<a href="{{ route('brands.create') }}" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white">+ Tambah Brand</a>@endif</div>
<section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-400"><tr><th class="p-4 text-left">Kode</th><th class="p-4 text-left">Nama</th><th class="p-4 text-left">Aksi</th></tr></thead><tbody>
@forelse($brands as $brand)<tr class="border-t"><td class="p-4 font-semibold text-orange-600">{{ $brand->code }}</td><td class="p-4">{{ $brand->name }}</td><td class="p-4"><a class="mr-3 text-blue-600" href="{{ route('brands.show',$brand) }}">Detail</a>@if(auth()->user()->hasPermission('motorcycle-masters.manage'))<a class="text-orange-600" href="{{ route('brands.edit',$brand) }}">Edit</a>@endif</td></tr>@empty<tr><td colspan="3" class="p-8 text-center text-slate-400">Belum ada brand.</td></tr>@endforelse
</tbody></table><div class="p-4">{{ $brands->links() }}</div></section>
@endsection
