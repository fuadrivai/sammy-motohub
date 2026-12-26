@extends('dealer.layouts.app')

@section('title', $salesOrder->so_number.' - Sammy MotoHub')

@section('content')
    @php($canManageWorkflow = auth()->user()->hasPermission('sales.workflow.manage'))

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Sales Order | {{ $salesOrder->so_number }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $salesOrder->customer->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $salesOrder->branch->name }} | {{ $salesOrder->sale_date?->format('d M Y') }}</p>
        </div>
        <a href="{{ route('sales.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Customer</p><p class="mt-2 font-bold">{{ $salesOrder->customer->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $salesOrder->customer->phone }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Unit</p><p class="mt-2 font-bold">{{ $salesOrder->motorcycle?->stock_code ?? '-' }}</p><p class="mt-1 text-xs text-slate-500">{{ $salesOrder->motorcycle?->motorcycleModel?->brand?->name }} {{ $salesOrder->motorcycle?->motorcycleModel?->name }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Sales penanggung jawab</p><p class="mt-2 font-bold">{{ $salesOrder->salesPerson?->name ?? '-' }}</p><p class="mt-1 text-xs text-slate-500">Dibuat oleh {{ $salesOrder->createdBy?->name ?? '-' }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Status transaksi</p><p class="mt-2 font-bold capitalize">{{ str_replace('_', ' ', $salesOrder->status) }}</p><p class="mt-1 text-xs text-slate-500 capitalize">{{ $salesOrder->payment_method }} | Rp {{ number_format((float) $salesOrder->total, 0, ',', '.') }}</p></div>
    </section>

    @if ($salesOrder->salesLead)
        <div class="mt-4 rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm">
            Transaksi dari lead
            <a class="font-semibold text-orange-700 underline" href="{{ route('sales-leads.show', $salesOrder->salesLead) }}">{{ $salesOrder->salesLead->customer->name }}</a>
        </div>
    @endif

    <div class="mt-6 grid gap-5 xl:grid-cols-2">
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div><h2 class="font-bold">Dokumen Customer</h2><p class="mt-1 text-xs text-slate-500">File disimpan privat dan hanya bisa diunduh oleh admin atau sales owner.</p></div>
                <span class="text-xs text-slate-500">{{ $salesOrder->documents->count() }} file</span>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @forelse ($salesOrder->documents as $document)
                    @php($previewUrl = route('sales.documents.preview', [$salesOrder, $document]))
                    @php($extension = strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION)))
                    <article class="overflow-hidden rounded-xl border bg-slate-50 p-3" id="document-preview-card-{{ $document->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold capitalize">{{ str_replace('_', ' ', $document->document_type) }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ $document->status }} | {{ $document->createdBy?->name ?? '-' }}</p>
                            </div>
                            <span class="rounded bg-white px-2 py-1 text-[10px] font-semibold uppercase text-slate-600">{{ $extension }}</span>
                        </div>
                        @if (in_array($extension, ['jpg', 'jpeg', 'png'], true))
                            <a class="mt-3 block overflow-hidden rounded-lg border bg-white" href="{{ $previewUrl }}" target="_blank" rel="noopener">
                                <img class="h-52 w-full object-contain" src="{{ $previewUrl }}" alt="Pratinjau {{ str_replace('_', ' ', $document->document_type) }}" loading="lazy">
                            </a>
                        @elseif ($extension === 'pdf')
                            <iframe class="mt-3 h-52 w-full rounded-lg border bg-white" src="{{ $previewUrl }}" title="Pratinjau {{ str_replace('_', ' ', $document->document_type) }}" loading="lazy"></iframe>
                        @else
                            <div class="mt-3 grid h-52 place-items-center rounded-lg border bg-white text-sm text-slate-500">Pratinjau tidak tersedia</div>
                        @endif
                        <div class="mt-3 flex justify-end gap-3 text-xs font-semibold">
                            <a class="text-orange-600 underline" href="{{ $previewUrl }}" target="_blank" rel="noopener">Buka Pratinjau</a>
                            <a class="text-slate-700 underline" href="{{ route('sales.documents.download', [$salesOrder, $document]) }}">Unduh</a>
                            @if ($canManageWorkflow && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
                                <form method="POST" action="{{ route('sales.documents.destroy', [$salesOrder, $document]) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 underline" type="submit">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-500 sm:col-span-2">Belum ada dokumen.</p>
                @endforelse
            </div>
            @if ($canManageWorkflow && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
                <form class="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-2" method="POST" enctype="multipart/form-data" action="{{ route('sales.documents.store', $salesOrder) }}">
                    @csrf
                    <label class="text-sm font-semibold">Jenis dokumen
                        <select class="mt-1 h-10 w-full rounded border px-3 font-normal" name="document_type" required>
                            <option value="identity_card">KTP</option><option value="family_card">Kartu Keluarga</option><option value="income_proof">Bukti Penghasilan</option><option value="other">Lainnya</option>
                        </select>
                    </label>
                    <label class="text-sm font-semibold">File (PDF/JPG/PNG, maks 5 MB)
                        <input class="mt-1 w-full text-xs" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required>
                    </label>
                    <label class="text-sm font-semibold sm:col-span-2">Catatan
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" name="notes">
                    </label>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white sm:col-span-2">Unggah Dokumen</button>
                </form>
            @endif
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Survey Tempat</h2>
            <div class="mt-4 space-y-2">
                @forelse ($salesOrder->surveys as $survey)
                    <article class="rounded-lg border p-3 text-sm">
                        <p class="font-semibold capitalize">{{ $survey->status }} | {{ $survey->scheduled_date?->format('d M Y') ?? 'Tanggal belum ditentukan' }}</p>
                        <p class="mt-1 text-slate-600">{{ $survey->address ?: 'Alamat belum dicatat' }}</p>
                        @if ($survey->result)<p class="mt-1 whitespace-pre-line text-slate-500">{{ $survey->result }}</p>@endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada jadwal / hasil survey.</p>
                @endforelse
            </div>
            @if ($canManageWorkflow && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
                <form class="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-2" method="POST" action="{{ route('sales.surveys.store', $salesOrder) }}">
                    @csrf
                    <label class="text-sm font-semibold">Status
                        <select class="mt-1 h-10 w-full rounded border px-3 font-normal" name="status"><option value="scheduled">Dijadwalkan</option><option value="passed">Lolos</option><option value="failed">Tidak lolos</option></select>
                    </label>
                    <label class="text-sm font-semibold">Tanggal survey
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="date" name="scheduled_date">
                    </label>
                    <label class="text-sm font-semibold sm:col-span-2">Alamat survey
                        <textarea class="mt-1 min-h-16 w-full rounded border p-2 font-normal" name="address">{{ $salesOrder->customer->address }}</textarea>
                    </label>
                    <label class="text-sm font-semibold sm:col-span-2">Hasil / catatan
                        <textarea class="mt-1 min-h-16 w-full rounded border p-2 font-normal" name="result"></textarea>
                    </label>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white sm:col-span-2">Simpan Survey</button>
                </form>
            @endif
        </section>

        @if ($salesOrder->payment_method === 'leasing')
            <section class="rounded-xl bg-white p-5 shadow-sm">
                <h2 class="font-bold">Pengajuan Leasing</h2>
                <div class="mt-4 space-y-2">
                    @forelse ($salesOrder->creditApplications as $application)
                        <article class="rounded-lg border p-3 text-sm">
                            <p class="font-semibold">{{ $application->company_name ?: 'Leasing belum ditentukan' }} | <span class="capitalize">{{ $application->status }}</span></p>
                            <p class="mt-1 text-slate-600">Pengajuan Rp {{ number_format((float) $application->requested_amount, 0, ',', '.') }} | DP Rp {{ number_format((float) $application->down_payment, 0, ',', '.') }} | {{ $application->tenor ?: '-' }} bulan</p>
                            @if ($application->notes)<p class="mt-1 text-slate-500">{{ $application->notes }}</p>@endif
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada pengajuan leasing.</p>
                    @endforelse
                </div>
                @if ($canManageWorkflow && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
                    <form class="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-2" method="POST" action="{{ route('sales.credit-applications.store', $salesOrder) }}">
                        @csrf
                        <label class="text-sm font-semibold">Perusahaan leasing
                            <input class="mt-1 h-10 w-full rounded border px-3 font-normal" name="company_name">
                        </label>
                        <label class="text-sm font-semibold">Status
                            <select class="mt-1 h-10 w-full rounded border px-3 font-normal" name="status">
                                <option value="submitted">Diajukan</option>
                                @if ($isAdmin)<option value="approved">Disetujui</option><option value="rejected">Ditolak</option>@else<option value="draft">Draft</option>@endif
                            </select>
                        </label>
                        <label class="text-sm font-semibold">Nilai pengajuan
                            <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="number" step="0.01" min="0" name="requested_amount" required>
                        </label>
                        <label class="text-sm font-semibold">DP disepakati
                            <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="number" step="0.01" min="0" max="{{ $salesOrder->total }}" name="down_payment" value="{{ $salesOrder->down_payment }}" required>
                        </label>
                        <label class="text-sm font-semibold">Tenor (bulan)
                            <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="number" min="1" max="84" name="tenor">
                        </label>
                        <label class="text-sm font-semibold sm:col-span-2">Catatan
                            <textarea class="mt-1 min-h-16 w-full rounded border p-2 font-normal" name="notes"></textarea>
                        </label>
                        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white sm:col-span-2">Simpan Pengajuan</button>
                    </form>
                @endif
            </section>
        @endif

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div><h2 class="font-bold">Pembayaran</h2><p class="mt-1 text-xs text-slate-500">Terverifikasi Rp {{ number_format($confirmedPayments, 0, ',', '.') }} dari Rp {{ number_format($salesOrder->payment_method === 'leasing' ? (float) $salesOrder->down_payment : (float) $salesOrder->total, 0, ',', '.') }} yang dibutuhkan sebelum serah-terima.</p></div>
            </div>
            <div class="mt-4 space-y-2">
                @forelse ($salesOrder->payments as $payment)
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 text-sm">
                        <div><p class="font-semibold capitalize">{{ str_replace('_', ' ', $payment->payment_type) }} | Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p><p class="text-xs text-slate-500">{{ $payment->payment_date->format('d M Y') }} | {{ $payment->reference_number ?: 'Tanpa referensi' }} | {{ $payment->status }}</p></div>
                        @if ($isAdmin && $payment->status === 'pending')
                            <div class="flex gap-2">
                                @foreach (['confirmed' => 'Konfirmasi', 'rejected' => 'Tolak'] as $status => $label)
                                    <form method="POST" action="{{ route('sales.payments.review', [$salesOrder, $payment]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $status }}">
                                        <button class="rounded border px-2.5 py-1.5 text-xs font-semibold">{{ $label }}</button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pembayaran.</p>
                @endforelse
            </div>
            @if ($canManageWorkflow && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
                <form class="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-2" method="POST" action="{{ route('sales.payments.store', $salesOrder) }}">
                    @csrf
                    <label class="text-sm font-semibold">Jumlah diterima
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="number" step="0.01" min="0.01" name="amount" required>
                    </label>
                    <label class="text-sm font-semibold">Tanggal pembayaran
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="date" name="payment_date" value="{{ now()->toDateString() }}" required>
                    </label>
                    <label class="text-sm font-semibold sm:col-span-2">No. referensi
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" name="reference_number">
                    </label>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white sm:col-span-2">Catat Pembayaran</button>
                </form>
            @endif
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Serah-terima Unit</h2>
            <div class="mt-4 space-y-2">
                @forelse ($salesOrder->deliveries as $delivery)
                    <article class="rounded-lg border p-3 text-sm">
                        <p class="font-semibold capitalize">{{ $delivery->method }} | {{ $delivery->status }}</p>
                        <p class="mt-1 text-slate-600">Jadwal {{ $delivery->scheduled_at?->format('d M Y H:i') ?? '-' }} | Diterima oleh {{ $delivery->received_by ?: '-' }}</p>
                        @if ($delivery->delivered_at)<p class="mt-1 text-xs text-slate-500">Diserahkan {{ $delivery->delivered_at->format('d M Y H:i') }} oleh {{ $delivery->confirmedBy?->name ?? '-' }}</p>@endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Belum ada jadwal serah-terima.</p>
                @endforelse
            </div>
            @if ($canManageWorkflow && $canDeliver && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
                <form class="mt-4 grid gap-3 border-t pt-4" method="POST" action="{{ route('sales.delivery.store', $salesOrder) }}">
                    @csrf
                    <label class="text-sm font-semibold">Metode
                        <select class="mt-1 h-10 w-full rounded border px-3 font-normal" name="method"><option value="pickup">Ambil di cabang</option><option value="delivery">Antar ke customer</option></select>
                    </label>
                    <label class="text-sm font-semibold">Jadwal
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="datetime-local" name="scheduled_at" value="{{ now()->addDay()->format('Y-m-d\TH:i') }}" required>
                    </label>
                    <label class="text-sm font-semibold">Alamat antar (jika dikirim)
                        <textarea class="mt-1 min-h-16 w-full rounded border p-2 font-normal" name="address">{{ $salesOrder->customer->address }}</textarea>
                    </label>
                    <button class="rounded-lg border px-4 py-2 text-sm font-semibold">Simpan Jadwal</button>
                </form>
            @elseif ($canManageWorkflow && ! $canDeliver && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">Selesaikan persetujuan leasing dan verifikasi DP, atau lunasi transaksi tunai, sebelum menjadwalkan serah-terima.</p>
            @endif
            @if ($canManageWorkflow && $canDeliver && $salesOrder->delivery?->status === 'scheduled')
                <form class="mt-4 grid gap-3 border-t pt-4" method="POST" action="{{ route('sales.delivery.confirm', $salesOrder) }}">
                    @csrf
                    <label class="text-sm font-semibold">Nama penerima unit
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" name="received_by" required>
                    </label>
                    <label class="text-sm font-semibold">Tanggal / waktu serah-terima
                        <input class="mt-1 h-10 w-full rounded border px-3 font-normal" type="datetime-local" name="delivered_at" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </label>
                    <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Konfirmasi Motor Diserahterimakan</button>
                </form>
            @endif
        </section>
    </div>

    @if ($canManageWorkflow && ! in_array($salesOrder->status, ['delivered', 'cancelled'], true))
        <section class="mt-5 rounded-xl border border-red-200 bg-white p-5">
            <h2 class="font-bold text-red-700">Batalkan Sales Order</h2>
            <p class="mt-1 text-sm text-slate-500">Unit yang masih direservasi akan dilepas kembali ke stok tersedia.</p>
            <form class="mt-3 flex flex-col gap-3 sm:flex-row" method="POST" action="{{ route('sales.cancel', $salesOrder) }}">
                @csrf
                <input class="h-10 flex-1 rounded border px-3" name="reason" placeholder="Alasan pembatalan" required>
                <button class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">Batalkan Transaksi</button>
            </form>
        </section>
    @endif
@endsection
