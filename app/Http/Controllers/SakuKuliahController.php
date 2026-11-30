<?php

namespace App\Http\Controllers;

use App\Models\DraftReview;
use App\Models\EvaluationLog;
use App\Models\SchedulePlan;
use App\Services\SakuKuliahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SakuKuliahController extends Controller
{
    public function index(): View
    {
        return view('saku-kuliah.index', [
            'recentDrafts' => DraftReview::latest()->take(5)->get(),
            'recentPlans' => SchedulePlan::latest()->take(5)->get(),
            'metrics' => [
                'total_calls' => EvaluationLog::count(),
                'valid_rate' => EvaluationLog::count() > 0
                    ? round((EvaluationLog::where('is_valid_schema', true)->count() / EvaluationLog::count()) * 100, 1)
                    : 100.0,
                'cache_hits' => EvaluationLog::where('cache_hit', true)->count(),
                'avg_latency_ms' => (int) round((float) EvaluationLog::avg('latency_ms')),
                'total_cost_usd' => round((float) EvaluationLog::sum('cost_usd_est'), 6),
            ],
        ]);
    }

    public function analyzeDraft(Request $request, SakuKuliahService $service): RedirectResponse
    {
        $validated = $request->validate([
            'judul_draf' => ['required', 'string', 'max:150'],
            'draf_tulisan' => ['required', 'string', 'min:40', 'max:8000'],
        ]);

        $result = $service->bedahDraf($validated['draf_tulisan']);

        $record = DraftReview::create([
            'judul_draf' => $validated['judul_draf'],
            'draf_tulisan' => $validated['draf_tulisan'],
            'extracted_claims_json' => $result['extracted'] ?? null,
            'critique_json' => $result['critique'] ?? null,
            'status' => $result['status'],
            'error_message' => $result['error'] ?? null,
        ]);

        return redirect()
            ->route('sakukuliah.index')
            ->with('active_tab', 'draft')
            ->with('latest_draft', $record)
            ->with($result['status'] === 'VALID' ? 'success' : 'error', $result['error'] ?? 'Analisis celah argumen selesai.');
    }

    public function planSchedule(Request $request, SakuKuliahService $service): RedirectResponse
    {
        $validated = $request->validate([
            'nama_minggu' => ['required', 'string', 'max:120'],
            'jadwal_raw' => ['required', 'string', 'max:4000'],
            'tugas_raw' => ['required', 'string', 'max:4000'],
        ]);

        $jadwalList = $this->parseJadwalLines($validated['jadwal_raw']);
        $tugasList = $this->parseTugasLines($validated['tugas_raw']);

        $result = $service->rencanakanMingguKuliah($jadwalList, $tugasList);

        $record = SchedulePlan::create([
            'nama_minggu' => $validated['nama_minggu'],
            'jadwal_tetap_json' => $jadwalList,
            'daftar_tugas_json' => $tugasList,
            'hasil_kalkulasi_json' => $result['kalkulasi'] ?? null,
            'rencana_ai_json' => $result['rencana'] ?? null,
            'status' => $result['status'],
            'error_message' => $result['error'] ?? null,
        ]);

        return redirect()
            ->route('sakukuliah.index')
            ->with('active_tab', 'schedule')
            ->with('latest_plan', $record)
            ->with($result['status'] === 'VALID' ? 'success' : 'error', $result['error'] ?? 'Rencana minggu kuliah berhasil disusun.');
    }

    /**
     * Format per baris: Nama Kegiatan | Hari | HH:MM | HH:MM
     */
    private function parseJadwalLines(string $raw): array
    {
        $lines = array_filter(array_map('trim', explode("
", $raw)));
        $items = [];

        foreach ($lines as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) >= 4) {
                $items[] = [
                    'nama' => $parts[0],
                    'hari' => $parts[1],
                    'mulai' => $parts[2],
                    'selesai' => $parts[3],
                ];
            }
        }

        return $items;
    }

    /**
     * Format per baris: Nama Tugas | Tenggat | Estimasi Jam
     */
    private function parseTugasLines(string $raw): array
    {
        $lines = array_filter(array_map('trim', explode("
", $raw)));
        $items = [];

        foreach ($lines as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) >= 3) {
                $items[] = [
                    'nama' => $parts[0],
                    'tenggat' => $parts[1],
                    'estimasi_jam' => (float) $parts[2],
                ];
            }
        }

        return $items;
    }
}
