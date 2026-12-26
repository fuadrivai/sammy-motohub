@php
    $monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    [$selectedYear, $selectedMonth] = array_map('intval', explode('-', $value));
    $selectedMonthName = $monthNames[$selectedMonth - 1] ?? 'Pilih bulan';
@endphp

<div class="relative" data-month-picker>
    <input type="hidden" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-month-picker-value>
    <button
        class="mt-1 flex h-11 w-full items-center justify-between rounded-lg border border-slate-200 bg-white px-3 text-left text-sm font-normal text-slate-700 shadow-sm transition hover:border-orange-300 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100"
        type="button"
        data-month-picker-trigger
        aria-label="Pilih periode: {{ $selectedMonthName }} {{ $selectedYear }}"
        aria-haspopup="dialog"
        aria-expanded="false"
        aria-controls="{{ $id }}-popup"
    >
        <span data-month-picker-display>{{ $selectedMonthName }} {{ $selectedYear }}</span>
        <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M16 3v4M8 3v4M3 11h18"/>
        </svg>
    </button>

    <div
        id="{{ $id }}-popup"
        class="absolute left-0 top-full z-50 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-3 shadow-xl"
        role="dialog"
        aria-label="Pilih bulan dan tahun"
        hidden
        data-month-picker-popup
    >
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-orange-300" type="button" data-month-picker-previous aria-label="Tahun sebelumnya">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <p class="text-sm font-bold text-slate-800" aria-live="polite" data-month-picker-year>{{ $selectedYear }}</p>
            <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-orange-300" type="button" data-month-picker-next aria-label="Tahun berikutnya">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>

        <div class="mt-3 grid grid-cols-3 gap-1" data-month-picker-months>
            @foreach ($monthNames as $index => $monthName)
                @php($monthNumber = $index + 1)
                <button
                    class="{{ $selectedMonth === $monthNumber ? 'bg-orange-500 text-white hover:bg-orange-600' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }} rounded-lg px-2 py-2.5 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-orange-300"
                    type="button"
                    data-month-picker-choice
                    data-month="{{ sprintf('%02d', $monthNumber) }}"
                    aria-pressed="{{ $selectedMonth === $monthNumber ? 'true' : 'false' }}"
                >{{ $monthName }}</button>
            @endforeach
        </div>

        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
            <button class="rounded-lg px-2 py-1.5 text-xs font-semibold text-orange-600 transition hover:bg-orange-50" type="button" data-month-picker-current>Bulan ini</button>
            <button class="rounded-lg px-2 py-1.5 text-xs font-semibold text-slate-500 transition hover:bg-slate-100" type="button" data-month-picker-close>Tutup</button>
        </div>
    </div>
</div>
