@if($selectedAnak && (($sppAlerts['overdueCount'] ?? 0) > 0 || ($sppAlerts['currentMonthNominal'] ?? 0) > 0))
    <div class="space-y-2.5">
        @if(($sppAlerts['overdueCount'] ?? 0) > 0)
            <div class="flex items-start gap-3 p-3.5 sm:p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-950 shadow-2xs">
                <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs sm:text-sm font-bold text-rose-900">
                        Tunggakan SPP {{ $sppAlerts['overdueCount'] }} Bulan ({{ $sppAlerts['overdueMonths'] }})
                    </p>
                    <p class="text-xs text-rose-800 mt-0.5">
                        Total tunggakan untuk <strong>{{ $selectedAnak->nama }}</strong> sebesar
                        <strong class="num-tabular">Rp {{ number_format($sppAlerts['overdueTotal'], 0, ',', '.') }}</strong>.
                        Mohon segera melakukan pembayaran melalui admin cabang.
                    </p>
                </div>
            </div>
        @endif

        @if(($sppAlerts['currentMonthNominal'] ?? 0) > 0)
            <div class="flex items-start gap-3 p-3.5 sm:p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 shadow-2xs">
                <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs sm:text-sm font-bold text-amber-900">
                        SPP Bulan {{ $sppAlerts['currentMonthLabel'] }} Belum Dibayar
                    </p>
                    <p class="text-xs text-amber-800 mt-0.5">
                        Tagihan bulan berjalan sebesar
                        <strong class="num-tabular">Rp {{ number_format($sppAlerts['currentMonthNominal'], 0, ',', '.') }}</strong>
                        belum dilunasi.
                    </p>
                </div>
            </div>
        @endif
    </div>
@endif
