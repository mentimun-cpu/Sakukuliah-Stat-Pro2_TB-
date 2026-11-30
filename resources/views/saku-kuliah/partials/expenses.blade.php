@php
    $logs = $logs ?? collect();
    $totalUsd = (float) $logs->sum('cost_usd_est');
    $totalIdr = $totalUsd * 16000;
    $avgIdr   = $logs->count() > 0 ? ($totalIdr / $logs->count()) : 0;
    $count    = $logs->count();
    $cacheHits = $logs->where('cache_hit', true)->count();
@endphp

<div class="grid gap-4 sm:grid-cols-3">
    @foreach ([
        ['Total Estimasi Biaya', 'Rp ' . number_format($totalIdr, 2, ',', '.'), '$' . number_format($totalUsd, 5) . ' USD'],
        ['Rata-rata / Eksekusi', 'Rp ' . number_format($avgIdr, 2, ',', '.'), 'estimasi token API'],
        ['Total Eksekusi & Cache', $count . ' catatan', 'Cache hit: ' . $cacheHits . 'x'],
    ] as [$label, $value, $hint])
        <div class="p-4 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
            <p class="text-xs text-[#706f6c] dark:text-[#A1A09A]">{{ $label }}</p>
            <p class="mt-1 text-xl font-semibold">{{ $value }}</p>
            <p class="mt-1 text-[11px] text-[#A1A09A]">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="mt-6 p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
    <h2 class="text-sm font-semibold mb-3">Rincian Penggunaan &amp; Evaluasi AI</h2>
    @if ($logs->isEmpty())
        <p class="text-xs text-[#A1A09A]">Belum ada catatan biaya. Jalankan Periksa Tugas atau Jadwal untuk mulai mencatat.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="text-left text-[#706f6c] dark:text-[#A1A09A] border-b border-[#e3e3e0] dark:border-[#3E3E3A]">
                    <tr>
                        <th class="py-2 pr-3">Waktu</th>
                        <th class="py-2 pr-3">Tahap</th>
                        <th class="py-2 pr-3">Model</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3 text-right">Latensi</th>
                        <th class="py-2 text-right">Estimasi Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e3e3e0] dark:divide-[#3E3E3A]">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="py-2 pr-3 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td class="py-2 pr-3">{{ $log->step_name ?? '-' }}</td>
                            <td class="py-2 pr-3">{{ $log->model_name ?? config('services.gemini.model') }}</td>
                            <td class="py-2 pr-3">
                                <span class="{{ $log->is_valid_schema ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} font-medium">
                                    {{ $log->cache_hit ? 'Cache Hit' : ($log->is_valid_schema ? 'Valid' : 'Gagal') }}
                                </span>
                            </td>
                            <td class="py-2 pr-3 text-right whitespace-nowrap">{{ $log->latency_ms ?? 0 }} ms</td>
                            <td class="py-2 text-right whitespace-nowrap">Rp {{ number_format(((float) ($log->cost_usd_est ?? 0)) * 16000, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
