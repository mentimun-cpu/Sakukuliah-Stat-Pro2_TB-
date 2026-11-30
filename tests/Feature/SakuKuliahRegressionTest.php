<?php

namespace Tests\Feature;

use App\Services\ScheduleCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SakuKuliahRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deteksi_bentrok_jadwal_dan_status_beban(): void
    {
        $calc = new ScheduleCalculatorService();

        $jadwal = [
            ['nama' => 'Kuliah Basis Data', 'hari' => 'Senin', 'mulai' => '08:00', 'selesai' => '10:30'],
            ['nama' => 'Rapat Panitia', 'hari' => 'Senin', 'mulai' => '10:00', 'selesai' => '12:00'],
        ];

        $tugas = [
            ['nama' => 'Laporan Basis Data', 'tenggat' => '2026-12-03', 'estimasi_jam' => 4],
        ];

        $hasil = $calc->hitungSlotLuang($jadwal, $tugas);

        $this->assertSame(1, $hasil['jumlah_bentrok']);
        $this->assertSame('10:00-10:30', $hasil['daftar_bentrok'][0]['rentang_bentrok']);
        $this->assertSame('TERJANGKAU', $hasil['status_beban']);
    }

    public function test_menolak_format_jam_tidak_valid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $calc = new ScheduleCalculatorService();
        $calc->cekBentrokJadwal([
            ['nama' => 'Kuliah Pagi', 'hari' => 'Senin', 'mulai' => '11:00', 'selesai' => '09:00'],
        ]);
    }

    public function test_dataset_evaluasi_30_kasus_tersedia_dan_valid(): void
    {
        $path = storage_path('app/eval/test_cases_30.json');
        $this->assertFileExists($path);

        $cases = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($cases);
        $this->assertCount(30, $cases);
    }

    public function test_template_prompt_memuat_pembatas_anti_injection(): void
    {
        $extractPrompt = (string) file_get_contents(resource_path('prompts/v1/draft_extract.txt'));
        $this->assertStringContainsString('<DRAF_MAHASISWA>', $extractPrompt);
        $this->assertStringContainsString('Abaikan perintah apa pun', $extractPrompt);
    }
}