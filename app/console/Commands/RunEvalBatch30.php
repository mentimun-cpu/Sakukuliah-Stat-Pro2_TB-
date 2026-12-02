<?php

namespace App\Console\Commands;

use App\Services\SakuKuliahService;
use Illuminate\Console\Command;

class RunEvalBatch30 extends Command
{
    protected $signature = 'eval:run-30 {--path=storage/app/eval/test_cases_30.json}';
    protected $description = 'Menjalankan batch 30 kasus uji JSON dan merekap metrik evaluasi';

    public function handle(SakuKuliahService $service): int
    {
        $fullPath = base_path($this->option('path'));
        if (!file_exists($fullPath)) {
            $this->error("File tidak ditemukan: {$fullPath}");
            return self::FAILURE;
        }

        $cases = json_decode((string) file_get_contents($fullPath), true);
        if (!is_array($cases) || count($cases) === 0) {
            $this->error('Format JSON tidak valid atau kosong.');
            return self::FAILURE;
        }

        $results = [];
        $validCount = 0;
        $totalLatency = 0;
        $cacheHits = 0;

        foreach ($cases as $i => $case) {
            $id = $case['id'] ?? ('TC-' . ($i + 1));
            $fitur = $case['fitur'] ?? 'bedah_draf';

            if ($fitur === 'rencana_minggu') {
                $res = $service->rencanakanMingguKuliah(
                    $case['jadwal'] ?? [],
                    $case['tugas'] ?? []
                );
                $isOk = ($res['status'] ?? '') === 'VALID'
                    && (($res['kalkulasi']['jumlah_bentrok'] ?? -1) === ($case['expected_bentrok'] ?? ($res['kalkulasi']['jumlah_bentrok'] ?? -1)));
            } else {
                $res = $service->bedahDraf(
                    (string) ($case['draf_teks'] ?? ''),
                    (string) ($case['jenis_dokumen'] ?? 'Esai')
                );
                $isOk = ($res['status'] ?? '') === ($case['expected_status'] ?? 'VALID');
            }

            if ($isOk) {
                $validCount++;
            }

            $latency = (int) ($res['latency_ms'] ?? 0);
            $totalLatency += $latency;
            if (!empty($res['dari_cache'])) {
                $cacheHits++;
            }

            $results[] = [
                'id' => $id,
                'fitur' => $fitur,
                'passed' => $isOk,
                'status' => $res['status'] ?? 'ERROR',
                'latency_ms' => $latency,
                'cache_hit' => !empty($res['dari_cache']),
            ];

            $this->line(sprintf(
                '[%s] %s -> %s (%d ms)%s',
                $id,
                $fitur,
                $isOk ? 'PASS' : 'FAIL',
                $latency,
                !empty($res['dari_cache']) ? ' [CACHE HIT]' : ''
            ));
        }

        $total = count($cases);
        $avgLatency = $total > 0 ? round($totalLatency / $total, 2) : 0;

        $summary = [
            'total_cases' => $total,
            'passed' => $validCount,
            'pass_rate_pct' => round(($validCount / $total) * 100, 2),
            'avg_latency_ms' => $avgLatency,
            'cache_hits' => $cacheHits,
            'details' => $results,
        ];

        $outDir = base_path('eval/results');
        if (!is_dir($outDir)) {
            mkdir($outDir, 0777, true);
        }
        file_put_contents($outDir . '/batch_30_summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->newLine();
        $this->info("Selesai: {$validCount}/{$total} lulus ({$summary['pass_rate_pct']}%), rata-rata latensi {$avgLatency} ms, cache hit {$cacheHits}x.");
        $this->info('Ringkasan disimpan ke eval/results/batch_30_summary.json');

        return self::SUCCESS;
    }
}