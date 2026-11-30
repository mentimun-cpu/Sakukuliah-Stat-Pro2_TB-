<?php

namespace Tests\Feature;

use App\Services\ScheduleCalculatorService;
use InvalidArgumentException;
use Tests\TestCase;

class SakuKuliahRegressionTest extends TestCase
{
    public function test_deteksi_bentrok_jadwal_secara_deterministik(): void
    {
        $calc = new ScheduleCalculatorService();

        $jadwal = [
            ['nama' => 'Kuliah Basis Data', 'hari' => 'Senin', 'mulai' => '08:00', 'selesai' => '10:30'],
            ['nama' => 'Rapat Panitia', 'hari' => 'Senin', 'mulai' => '10:00', 'selesai' => '12:00'],
            ['nama' => 'Praktikum Jaringan', 'hari' => 'Selasa', 'mulai' => '13:00', 'selesai' => '15:00'],
        ];

        $tugas = [
            ['nama' => 'Laporan Basis Data', 'tenggat' => 'Rabu', 'estimasi_jam' => 4],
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
            ['nama' => 'Kuliah Pagi', 'hari' => 'Senin', 'mulai' => '10:00', 'selesai' => '09:00'],
        ]);
    }
}
