<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\EvaluationLog;
use App\Services\SakuKuliahService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SakuKuliahController extends Controller
{
    public function dashboard()
    {
        $plans = AcademicSession::where('fitur', 'rencana_mingguan')->latest()->take(15)->get();
        $drafts = AcademicSession::where('fitur', 'bedah_draf')->latest()->take(15)->get();

        $schedules = [];
        $deadlines = [];
        $calendarEvents = [];
        $weeklyAnalyses = [];

        foreach ($plans as $plan) {
            $jadwalItems = json_decode((string) $plan->input_utama, true);
            if (is_array($jadwalItems)) {
                foreach ($jadwalItems as $j) {
                    $schedules[] = [
                        'id' => 'sch-' . $plan->id . '-' . md5(json_encode($j)),
                        'session_id' => $plan->id,
                        'nama' => $j['nama'] ?? 'Kegiatan',
                        'aktivitas' => $j['aktivitas'] ?? 'Kuliah',
                        'hari' => $j['hari'] ?? 'Senin',
                        'mulai' => $j['mulai'] ?? '08:00',
                        'selesai' => $j['selesai'] ?? '10:00',
                        'sesi' => $plan->judul_sesi,
                    ];
                }
            }

            $tugasItems = json_decode((string) $plan->input_sekunder, true);
            if (is_array($tugasItems)) {
                foreach ($tugasItems as $t) {
                    $deadlineDate = $t['deadline'] ?? $plan->created_at->format('Y-m-d');
                    $evId = 'ev-tgs-' . $plan->id . '-' . md5(json_encode($t));
                    $deadlines[] = [
                        'id' => $evId,
                        'session_id' => $plan->id,
                        'title' => $t['nama'] ?? 'Tugas',
                        'date' => $deadlineDate,
                        'estimasi_jam' => $t['estimasi_jam'] ?? 1,
                        'type' => 'deadline',
                        'completed' => false,
                        'sesi' => $plan->judul_sesi,
                    ];
                    $calendarEvents[] = [
                        'id' => $evId,
                        'session_id' => $plan->id,
                        'title' => 'Deadline: ' . ($t['nama'] ?? 'Tugas') . ' (' . ($t['estimasi_jam'] ?? 1) . ' jam)',
                        'date' => $deadlineDate,
                        'type' => 'deadline',
                        'completed' => false,
                    ];
                }
            }

            $planEvId = 'ev-plan-' . $plan->id;
            $calendarEvents[] = [
                'id' => $planEvId,
                'session_id' => $plan->id,
                'title' => 'Rencana: ' . $plan->judul_sesi,
                'date' => $plan->created_at->format('Y-m-d'),
                'type' => 'schedule',
                'completed' => false,
            ];

            $structured = is_array($plan->hasil_terstruktur) ? $plan->hasil_terstruktur : [];
            $weeklyAnalyses[] = [
                'id' => $plan->id,
                'judul_sesi' => $plan->judul_sesi,
                'status' => $plan->status,
                'created_at' => $plan->created_at?->format('d M Y H:i'),
                'hasil_akhir' => $plan->hasil_akhir,
                'kalkulasi' => $structured['kalkulasi'] ?? null,
                'rencana' => $structured['rencana'] ?? null,
                'delete_url' => route('sakukuliah.session.destroy', $plan->id),
            ];
        }

        $draftHistory = $drafts->map(fn ($d) => [
            'id' => $d->id,
            'judul' => $d->judul_sesi,
            'jenis' => $d->input_sekunder ?? 'Esai',
            'status' => $d->status,
            'created_at' => $d->created_at?->format('Y-m-d H:i'),
        ])->values()->all();

        return view('saku-kuliah.index', [
            'activeTab' => 'dashboard',
            'riwayat' => AcademicSession::latest()->take(10)->get(),
            'weeklyAnalyses' => $weeklyAnalyses,
            'syncPayload' => [
                'schedules' => $schedules,
                'deadlines' => $deadlines,
                'calendarEvents' => $calendarEvents,
                'drafts' => $draftHistory,
                'weeklyAnalyses' => $weeklyAnalyses,
            ],
        ]);
    }

    public function arguments()
    {
        $riwayat = AcademicSession::where('fitur', 'bedah_draf')->latest()->take(15)->get();

        return view('saku-kuliah.index', [
            'activeTab' => 'draft',
            'riwayat' => $riwayat,
            'draftSync' => $riwayat->map(fn ($d) => [
                'id' => $d->id,
                'judul' => $d->judul_sesi,
                'jenis' => $d->input_sekunder ?? 'Esai',
                'status' => $d->status,
                'created_at' => $d->created_at?->format('Y-m-d H:i'),
            ])->values()->all(),
        ]);
    }

    public function tasks()
    {
        $plans = AcademicSession::where('fitur', 'rencana_mingguan')->latest()->take(15)->get();

        return view('saku-kuliah.index', [
            'activeTab' => 'schedule',
            'riwayat' => $plans,
        ]);
    }

    public function expenses()
    {
        $logs = EvaluationLog::latest()->take(30)->get();

        return view('saku-kuliah.index', [
            'activeTab' => 'expenses',
            'logs' => $logs,
            'riwayat' => AcademicSession::latest()->take(10)->get(),
            'validRate' => $this->hitungValidRate(),
        ]);
    }

    public function index()
    {
        return redirect()->route('dashboard');
    }

    public function prosesDraf(Request $request, SakuKuliahService $service)
    {
        $validated = $request->validate([
            'judul_sesi' => 'required|string|max:150',
            'jenis_dokumen' => 'required|in:Esai,Makalah,Proposal Skripsi',
            'draf_teks' => 'required|string|min:40|max:8000',
        ]);

        $hasil = $service->bedahDraf($validated['draf_teks'], $validated['jenis_dokumen']);
        $status = $hasil['status'] ?? 'ERROR';

        $hasilAkhir = $status === 'ERROR'
            ? ($hasil['error'] ?? 'Terjadi kesalahan saat memproses draf.')
            : ($hasil['hasil_akhir'] ?? 'Analisis selesai.');

        $session = AcademicSession::create([
            'fitur' => 'bedah_draf',
            'judul_sesi' => $validated['judul_sesi'],
            'input_utama' => $validated['draf_teks'],
            'input_sekunder' => $validated['jenis_dokumen'],
            'hasil_terstruktur' => $hasil['hasil_terstruktur'] ?? null,
            'hasil_akhir' => $hasilAkhir,
            'status' => $status,
            'latency_ms' => $hasil['latency_ms'] ?? 0,
            'estimasi_token' => $hasil['estimasi_token'] ?? 0,
            'dari_cache' => $hasil['dari_cache'] ?? false,
        ]);

        return redirect()
            ->route('arguments.index')
            ->with('active_session', $session->id)
            ->with($status === 'VALID' ? 'success' : 'error', $status === 'VALID'
                ? 'Analisis celah argumen berhasil disusun.'
                : $hasilAkhir);
    }

    public function prosesJadwal(Request $request, SakuKuliahService $service)
    {
        $validated = $request->validate([
            'judul_sesi' => 'required|string|max:150',
            'jadwal' => 'required|array|min:1',
            'jadwal.*.nama' => 'required|string|max:120',
            'jadwal.*.aktivitas' => 'nullable|string|max:50',
            'jadwal.*.hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'jadwal.*.mulai' => 'required|date_format:H:i',
            'jadwal.*.selesai' => 'required|date_format:H:i',
            'tugas' => 'required|array|min:1',
            'tugas.*.nama' => 'required|string|max:150',
            'tugas.*.deadline' => 'required|date',
            'tugas.*.estimasi_jam' => 'required|numeric|min:0.5|max:40',
        ]);

        $dayMap = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];

        $jadwalList = [];
        foreach ($validated['jadwal'] as $item) {
            $aktivitas = trim((string) ($item['aktivitas'] ?? 'Kuliah'));
            $nama = trim((string) $item['nama']);
            $jadwalList[] = [
                'nama' => $aktivitas !== '' ? "[{$aktivitas}] {$nama}" : $nama,
                'aktivitas' => $aktivitas,
                'hari' => $item['hari'],
                'mulai' => $item['mulai'],
                'selesai' => $item['selesai'],
            ];
        }

        $tugasList = [];
        foreach ($validated['tugas'] as $item) {
            $dateObj = Carbon::parse($item['deadline']);
            $hariNama = $dayMap[$dateObj->dayOfWeek] ?? 'Senin';
            $tugasList[] = [
                'nama' => trim((string) $item['nama']),
                'deadline' => $dateObj->format('Y-m-d'),
                'tenggat' => $hariNama . ', ' . $dateObj->format('d M Y'),
                'estimasi_jam' => (float) $item['estimasi_jam'],
            ];
        }

        $hasil = $service->rencanakanMingguKuliah($jadwalList, $tugasList);
        $status = $hasil['status'] ?? 'ERROR';

        $hasilAkhir = $status === 'ERROR'
            ? ($hasil['error'] ?? 'Terjadi kesalahan saat menyusun rencana jadwal.')
            : ($hasil['hasil_akhir'] ?? 'Rencana selesai.');

        $session = AcademicSession::create([
            'fitur' => 'rencana_mingguan',
            'judul_sesi' => $validated['judul_sesi'],
            'input_utama' => json_encode($jadwalList, JSON_UNESCAPED_UNICODE),
            'input_sekunder' => json_encode($tugasList, JSON_UNESCAPED_UNICODE),
            'hasil_terstruktur' => $hasil['hasil_terstruktur'] ?? null,
            'hasil_akhir' => $hasilAkhir,
            'status' => $status,
            'latency_ms' => $hasil['latency_ms'] ?? 0,
            'estimasi_token' => $hasil['estimasi_token'] ?? 0,
            'dari_cache' => $hasil['dari_cache'] ?? false,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('active_session', $session->id)
            ->with('synced_schedule_payload', [
                'schedules' => $jadwalList,
                'deadlines' => array_map(fn ($t) => [
                    'id' => 'tgs-' . $session->id . '-' . md5($t['nama'] . $t['deadline']),
                    'session_id' => $session->id,
                    'title' => $t['nama'],
                    'date' => $t['deadline'],
                    'estimasi_jam' => $t['estimasi_jam'],
                    'type' => 'deadline',
                    'completed' => false,
                    'sesi' => $validated['judul_sesi'],
                ], $tugasList),
            ])
            ->with($status === 'VALID' ? 'success' : 'error', $status === 'VALID'
                ? 'Pengecekan bentrok & rencana belajar mingguan berhasil disusun.'
                : $hasilAkhir);
    }

    public function destroySession(AcademicSession $session)
    {
        $session->delete();

        return back()->with('success', 'Riwayat sesi berhasil dihapus.');
    }

    private function hitungValidRate(): int
    {
        $totalSteps = EvaluationLog::count();
        if ($totalSteps > 0) {
            $validSteps = EvaluationLog::where('is_valid_schema', true)->count();
            return (int) round(($validSteps / $totalSteps) * 100);
        }
        return 100;
    }
}
