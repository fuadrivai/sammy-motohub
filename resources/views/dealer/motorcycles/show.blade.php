@extends('dealer.layouts.app')

@section('title', $motorcycle->stock_code.' - Sammy MotoHub')

@section('content')
    <div class="flex items-center justify-between">
        <div><p class="text-sm text-slate-500">Detail unit</p><h1 class="mt-1 text-2xl font-bold">{{ $motorcycle->stock_code }}</h1></div>
        <div class="flex gap-2"><a class="rounded-lg border px-4 py-2.5 text-sm" href="{{ route('motorcycles.edit', $motorcycle) }}">Edit</a><a class="rounded-lg border px-4 py-2.5 text-sm" href="{{ route('motorcycles.index') }}">Kembali</a></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(320px,.85fr)]">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            @php($primaryImage = $motorcycle->images->first())
            <div class="relative aspect-[4/3] overflow-hidden rounded-lg bg-slate-100">
                @if ($primaryImage)
                    <img id="primary-motorcycle-image" class="h-full w-full object-cover" src="{{ asset('storage/'.$primaryImage->path) }}" alt="{{ $motorcycle->motorcycleModel->name }}" data-current-image="0">
                    @if ($motorcycle->images->count() > 1)
                        <button type="button" id="previous-motorcycle-image" class="absolute left-3 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-xl shadow" aria-label="Gambar sebelumnya">‹</button>
                        <button type="button" id="next-motorcycle-image" class="absolute right-3 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-xl shadow" aria-label="Gambar berikutnya">›</button>
                    @endif
                @else
                    <div class="grid h-full place-items-center text-slate-400">Belum ada gambar</div>
                @endif
            </div>
            @if ($motorcycle->images->count() > 1)
                <div class="mt-3 grid grid-cols-5 gap-2">
                    @foreach ($motorcycle->images as $index => $image)
                        <button type="button" class="motorcycle-thumbnail aspect-square overflow-hidden rounded border border-slate-200" data-image-index="{{ $index }}" data-image-src="{{ asset('storage/'.$image->path) }}">
                            <img class="h-full w-full object-cover" src="{{ asset('storage/'.$image->path) }}" alt="">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <p class="text-sm font-semibold text-orange-500">{{ $motorcycle->motorcycleModel->brand->name }}</p>
            <h2 class="mt-1 text-3xl font-bold">{{ $motorcycle->motorcycleModel->name }} {{ $motorcycle->motorcycleVariant?->name }}</h2>
            @if ($motorcycle->selling_price !== null)
                <p class="mt-4 text-2xl font-bold text-slate-900">Rp {{ number_format((float) $motorcycle->selling_price, 0, ',', '.') }}</p>
            @endif
            <div class="mt-5 flex flex-wrap gap-2">
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-600">{{ $motorcycle->stock_status }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm">{{ $motorcycle->production_year ?: '-' }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm">{{ $motorcycle->motorcycleColor?->name ?: $motorcycle->color ?: '-' }}</span>
            </div>
            @if ($motorcycle->description)
                <p class="mt-5 leading-7 text-slate-600">{{ $motorcycle->description }}</p>
            @endif
            <dl class="mt-6 grid grid-cols-2 gap-4 border-t pt-5 text-sm">
                <div><dt class="text-slate-400">Nomor Mesin</dt><dd class="mt-1 font-semibold">{{ $motorcycle->engine_number }}</dd></div>
                <div><dt class="text-slate-400">Nomor Rangka</dt><dd class="mt-1 font-semibold">{{ $motorcycle->chassis_number }}</dd></div>
                <div><dt class="text-slate-400">Tanggal Datang</dt><dd class="mt-1 font-semibold">{{ $motorcycle->arrival_date?->format('d M Y') ?: '-' }}</dd></div>
                <div><dt class="text-slate-400">Lokasi</dt><dd class="mt-1 font-semibold">{{ $motorcycle->location?->branch?->name }} - {{ $motorcycle->location?->name }}</dd></div>
            </dl>
        </div>
    </div>

    @if ($motorcycle->acquisitions->isNotEmpty())
        <section class="mt-6 rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Riwayat Akuisisi</h2>
            <div class="mt-4 divide-y divide-slate-100">
                @foreach ($motorcycle->acquisitions as $acquisition)
                    <div class="flex flex-wrap items-start justify-between gap-3 py-4 first:pt-0 last:pb-0">
                        <div>
                            <p class="font-semibold">{{ ucfirst($acquisition->acquisition_type) }} · {{ $acquisition->acquired_at->format('d M Y') }}</p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $acquisition->location?->branch?->name ?? '-' }} · {{ $acquisition->location?->name ?? 'Lokasi tidak tersedia' }}
                                @if ($acquisition->seller_name)
                                    · Penjual: {{ $acquisition->seller_name }}
                                @endif
                            </p>
                            @if ($acquisition->notes)
                                <p class="mt-1 text-sm text-slate-600">{{ $acquisition->notes }}</p>
                            @endif
                        </div>
                        <div class="text-right">
                            <p class="font-semibold">{{ $acquisition->purchase_cost !== null ? 'Rp '.number_format((float) $acquisition->purchase_cost, 0, ',', '.') : '-' }}</p>
                            <p class="mt-1 text-xs capitalize text-slate-500">{{ $acquisition->condition }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($motorcycle->stnk_path || $motorcycle->bpkb_path)
        <section class="mt-6 rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Dokumen Kendaraan</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ([
                    ['type' => 'stnk', 'label' => 'STNK', 'path' => $motorcycle->stnk_path],
                    ['type' => 'bpkb', 'label' => 'BPKB', 'path' => $motorcycle->bpkb_path],
                ] as $document)
                    @if ($document['path'])
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 p-4">
                            <span class="font-semibold">{{ $document['label'] }}</span>
                            <div class="flex items-center gap-2">
                                <a
                                    class="rounded-lg border border-orange-200 px-3 py-2 text-xs font-semibold text-orange-600 hover:bg-orange-50"
                                    href="{{ route('motorcycles.documents.preview', [$motorcycle, $document['type']]) }}"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Preview
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('motorcycles.documents.destroy', [$motorcycle, $document['type']]) }}"
                                    onsubmit="return confirm('Yakin ingin menghapus dokumen {{ $document['label'] }}?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50" type="submit">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    <div class="mt-6 rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Histori Pergerakan</h2>
            <div class="mt-4 space-y-3">
                @forelse ($motorcycle->movements()->latest('movement_date')->get() as $movement)
                    <div class="border-l-2 border-blue-500 pl-3">
                        <div class="font-medium">{{ str_replace('_', ' ', ucfirst($movement->movement_type)) }}</div>
                        @if ($movement->fromLocation || $movement->toLocation)
                            <div class="mt-1 text-sm text-slate-600">
                                {{ $movement->fromLocation?->branch?->name ?: '-' }} - {{ $movement->fromLocation?->name ?: '-' }}
                                <span class="mx-1 text-slate-400">→</span>
                                {{ $movement->toLocation?->branch?->name ?: '-' }} - {{ $movement->toLocation?->name ?: '-' }}
                            </div>
                        @endif
                        <div class="text-xs text-slate-400">{{ $movement->movement_date->format('d M Y H:i') }}</div>
                    </div>
                @empty
                    <p class="text-slate-500">Belum ada histori.</p>
                @endforelse
            </div>
    </div>
@endsection

@push('scripts')
    <script>
        const primaryImage = document.getElementById('primary-motorcycle-image');
        const thumbnails = [...document.querySelectorAll('.motorcycle-thumbnail')];

        if (primaryImage) {
            const showImage = (index) => {
                const thumbnail = thumbnails[index];
                if (! thumbnail) return;
                primaryImage.src = thumbnail.dataset.imageSrc;
                primaryImage.dataset.currentImage = index;
                thumbnails.forEach((item, itemIndex) => item.classList.toggle('ring-2', itemIndex === index));
                thumbnails.forEach((item, itemIndex) => item.classList.toggle('ring-orange-500', itemIndex === index));
            };

            thumbnails.forEach((thumbnail, index) => thumbnail.addEventListener('click', () => showImage(index)));
            document.getElementById('previous-motorcycle-image')?.addEventListener('click', () => {
                const current = Number(primaryImage.dataset.currentImage || 0);
                showImage((current - 1 + thumbnails.length) % thumbnails.length);
            });
            document.getElementById('next-motorcycle-image')?.addEventListener('click', () => {
                const current = Number(primaryImage.dataset.currentImage || 0);
                showImage((current + 1) % thumbnails.length);
            });
            showImage(0);
        }
    </script>
@endpush
