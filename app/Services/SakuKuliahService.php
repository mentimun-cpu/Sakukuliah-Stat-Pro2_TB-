<?php

namespace App\Services;

use App\Models\EvaluationLog;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SakuKuliahService
{
    protected string $apiKey;
    protected string $model;
    protected string $promptVersion = 'v1';

    public function __construct(
        protected ScheduleCalculatorService $calculator
    ) {
        $this->apiKey = trim((string) (config('services.gemini.api_key') ?: env('GEMINI_API_KEY')));
        $this->model = trim((string) (config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-2.5-flash')));
    }

    public function bedahDraf(string $drafTulisan): array
    {
        $cleanDraft = trim($drafTulisan);
        if (mb_strlen($cleanDraft) < 40) {
            return [
                'status' => 'ERROR',
                'error' => 'Draf terlalu pendek. Masukkan minimal 1 paragraf argumen (>= 40 karakter).',
            ];
        }

        $prompt1 = $this->renderPrompt('draft_extract.txt', [
            'draf_tulisan' => $cleanDraft,
        ]);

        $step1 = $this->callJsonWithGuardrail(
            fitur: 'bedah_draf',
            stepName: 'step_1_extract_claims',
            prompt: $prompt1,
            requiredKeys: ['klaim_utama', 'alur_premis', 'bukti_disebutkan', 'kesimpulan']
        );

        if (!$step1['ok']) {
            return [
                'status' => 'ERROR',
                'error' => 'Gagal mengekstrak struktur argumen draf pada Tahap 1. Detail: ' . ($step1['error'] ?? '-'),
                'extracted' => null,
                'critique' => null,
            ];
        }

        $prompt2 = $this->renderPrompt('draft_critique.txt', [
            'struktur_argumen_json' => json_encode($step1['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'draf_tulisan' => $cleanDraft,
        ]);

        $step2 = $this->callJsonWithGuardrail(
            fitur: 'bedah_draf',
            stepName: 'step_2_critique_logic',
            prompt: $prompt2,
            requiredKeys: ['langkah_analisis', 'celah_logika', 'pertanyaan_bimbingan', 'saran_perbaikan']
        );

        if (!$step2['ok']) {
            return [
                'status' => 'ERROR',
                'error' => 'Gagal menyusun analisis celah argumen pada Tahap 2. Detail: ' . ($step2['error'] ?? '-'),
                'extracted' => $step1['data'],
                'critique' => null,
            ];
        }

        return [
            'status' => 'VALID',
            'extracted' => $step1['data'],
            'critique' => $step2['data'],
            'error' => null,
        ];
    }

    public function rencanakanMingguKuliah(array $jadwalTetap, array $daftarTugas): array
    {
        try {
            $hasilKalkulasi = $this->calculator->hitungSlotLuang($jadwalTetap, $daftarTugas);
        } catch (Exception $e) {
            return [
                'status' => 'ERROR',
                'error' => 'Input jadwal/tugas tidak valid: ' . $e->getMessage(),
                'kalkulasi' => null,
                'rencana' => null,
            ];
        }

        $promptPlan = $this->renderPrompt('schedule_plan.txt', [
            'hasil_kalkulasi_json' => json_encode($hasilKalkulasi, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'daftar_tugas_json' => json_encode($daftarTugas, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ]);

        $stepPlan = $this->callJsonWithGuardrail(
            fitur: 'rencana_minggu',
            stepName: 'step_1_schedule_plan',
            prompt: $promptPlan,
            requiredKeys: ['langkah_prioritas', 'peringatan_bentrok', 'rencana_blok_belajar', 'catatan_kesejahteraan']
        );

        if (!$stepPlan['ok']) {
            return [
                'status' => 'ERROR',
                'error' => 'Kalkulasi jadwal berhasil, tetapi penyusunan rekomendasi AI gagal. Detail: ' . ($stepPlan['error'] ?? '-'),
                'kalkulasi' => $hasilKalkulasi,
                'rencana' => null,
            ];
        }

        return [
            'status' => 'VALID',
            'kalkulasi' => $hasilKalkulasi,
            'rencana' => $stepPlan['data'],
            'error' => null,
        ];
    }

    protected function renderPrompt(string $templateFile, array $variables): string
    {
        $path = resource_path("prompts/{$this->promptVersion}/{$templateFile}");
        if (!file_exists($path)) {
            throw new RuntimeException("File prompt tidak ditemukan: {$path}");
        }

        $template = (string) file_get_contents($path);

        foreach ($variables as $key => $value) {
            $template = str_replace('{{' . $key . '}}', (string) $value, $template);
        }

        if (preg_match('/\{\{[a-zA-Z0-9_]+\}\}/', $template, $match)) {
            throw new RuntimeException("Variabel template belum terisi: {$match[0]}");
        }

        return $template;
    }

    protected function callJsonWithGuardrail(
        string $fitur,
        string $stepName,
        string $prompt,
        array $requiredKeys
    ): array {
        $cacheKey = 'sakukuliah:' . $this->promptVersion . ':' . $this->model . ':' . hash('sha256', $prompt);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            $this->recordLog($fitur, $stepName, true, 0, true, 0, $prompt, (string) json_encode($cached), 'Cache hit');
            return ['ok' => true, 'data' => $cached, 'error' => null];
        }

        $startTime = microtime(true);
        $lastError = 'Respons tidak valid';
        $retryCount = 0;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $retryCount = $attempt - 1;
            $activePrompt = $attempt === 1
                ? $prompt
                : $prompt . "\n\nPERINGATAN FORMAT: Keluaran sebelumnya tidak memenuhi skema JSON wajib ("
                    . implode(', ', $requiredKeys)
                    . "). Kembalikan HANYA objek JSON murni yang valid.";

            try {
                $raw = $this->requestGemini($activePrompt);
                $cleaned = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($raw)));
                $decoded = json_decode($cleaned, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && $this->hasRequiredKeys($decoded, $requiredKeys)) {
                    $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
                    Cache::put($cacheKey, $decoded, now()->addHours(12));
                    $this->recordLog($fitur, $stepName, true, $retryCount, false, $latencyMs, $activePrompt, $raw, 'OK');

                    return ['ok' => true, 'data' => $decoded, 'error' => null];
                }

                $lastError = 'Format JSON tidak sesuai skema wajib.';
            } catch (Exception $e) {
                $lastError = $e->getMessage();
                Log::warning("SakuKuliah [{$fitur}:{$stepName}] attempt {$attempt} gagal: " . $lastError);
            }
        }

        $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
        $this->recordLog($fitur, $stepName, false, $retryCount, false, $latencyMs, $prompt, $lastError, $lastError);

        return ['ok' => false, 'data' => null, 'error' => $lastError];
    }

    protected function requestGemini(string $prompt): string
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY belum diisi pada file .env.');
        }

        $models = array_values(array_unique(array_filter([
            $this->model,
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
        ])));

        $errors = [];
        foreach ($models as $modelName) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent";

            $http = Http::timeout(45)->withHeaders(['Content-Type' => 'application/json']);
            if (app()->isLocal()) {
                $http = $http->withoutVerifying();
            }

            $response = $http->post($url . '?key=' . $this->apiKey, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'responseMimeType' => 'application/json',
                ],
            ]);

            if ($response->successful()) {
                $text = $response->json('candidates.0.content.parts.0.text');
                if (is_string($text) && trim($text) !== '') {
                    return $text;
                }
                $errors[] = "[{$modelName}] Respons kosong";
                continue;
            }

            $status = $response->status();
            $msg = (string) ($response->json('error.message') ?? $response->body());
            $errors[] = "[{$modelName} HTTP {$status}] " . mb_substr($msg, 0, 180);

            if (!in_array($status, [404, 429, 503], true)) {
                break;
            }
        }

        throw new RuntimeException(implode(' | ', $errors));
    }

    protected function hasRequiredKeys(array $data, array $requiredKeys): bool
    {
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $data)) {
                return false;
            }
        }

        return true;
    }

    protected function recordLog(
        string $fitur,
        string $stepName,
        bool $isValid,
        int $retryCount,
        bool $cacheHit,
        int $latencyMs,
        string $inputText,
        string $outputText,
        string $notes
    ): void {
        $inTokens = $cacheHit ? 0 : (int) ceil(mb_strlen($inputText) / 4);
        $outTokens = $cacheHit ? 0 : (int) ceil(mb_strlen($outputText) / 4);
        $costEst = (($inTokens / 1_000_000) * 0.15) + (($outTokens / 1_000_000) * 0.60);

        EvaluationLog::create([
            'fitur' => $fitur,
            'step_name' => $stepName,
            'prompt_version' => $this->promptVersion,
            'model_name' => $this->model,
            'is_valid_schema' => $isValid,
            'retry_count' => $retryCount,
            'cache_hit' => $cacheHit,
            'latency_ms' => $latencyMs,
            'input_tokens_est' => $inTokens,
            'output_tokens_est' => $outTokens,
            'cost_usd_est' => $costEst,
            'notes' => mb_substr($notes, 0, 500),
        ]);
    }
}