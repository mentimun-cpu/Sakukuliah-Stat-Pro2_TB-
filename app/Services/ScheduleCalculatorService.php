<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Layanan deterministik (Function Calling host) untuk mendeteksi bentrok jadwal
 * dan menghitung sisa jam luang mingguan secara akurat tanpa mengandalkan aritmetika LLM.
 */
class ScheduleCalculatorService
{
    private const VALID_DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /**
     * Tool 1: Memeriksa bentrok antar-blok jadwal tetap dalam satu minggu.
     *
     * @param array<int, array{nama: string, hari: string, mulai: string, selesai: string}> $jadwalList
     * @return array<int, array{hari: string, item_1: string, item_2: string, rentang_bentrok: string}>
     */
    public function cekBentrokJadwal(array $jadwalList): array
    {
        $normalized = $this->normalizeAndValidateJadwal($jadwalList);
        $byDay = [];

        foreach ($normalized as $item) {
            $byDay[$item['hari']][] = $item;
        }

        $conflicts = [];
        foreach ($byDay as $hari => $items) {
            usort($items, fn (array $a, array $b) => $a['start_min'] <=> $b['start_min']);
            $count = count($items);

            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if ($items[$j]['start_min'] < $items[$i]['end_min']) {
                        $overlapStart = max($items[$i]['start_min'], $items[$j]['start_min']);
                        $overlapEnd = min($items[$i]['end_min'], $items[$j]['end_min']);

                        $conflicts[] = [
                            'hari' => $hari,
                            'item_1' => $items[$i]['nama'] . ' (' . $items[$i]['mulai'] . '-' . $items[$i]['selesai'] . ')',
                            'item_2' => $items[$j]['nama'] . ' (' . $items[$j]['mulai'] . '-' . $items[$j]['selesai'] . ')',
                            'rentang_bentrok' => $this->minutesToTime($overlapStart) . '-' . $this->minutesToTime($overlapEnd),
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }

    /**
     * Tool 2: Menghitung total jam terpakai, sisa jam produktif realistis (07:00-22:00 dikurangi jeda),
     * dan kelayakan terhadap total jam tugas.
     */
    public function hitungSlotLuang(array $jadwalList, array $tugasList): array
    {
        $normalized = $this->normalizeAndValidateJadwal($jadwalList);
        $bentrok = $this->cekBentrokJadwal($jadwalList);

        // Kapasitas produktif manusiawi per hari: 10 jam (dari rentang 07:00-22:00 setelah dikurangi makan/istirahat/mobilisasi)
        $dailyProductiveCapacityHours = 10.0;
        $perHari = [];

        foreach (self::VALID_DAYS as $day) {
            $perHari[$day] = [
                'jam_terjadwal' => 0.0,
                'sisa_jam_luang' => $dailyProductiveCapacityHours,
            ];
        }

        foreach ($normalized as $item) {
            $durationHours = round(($item['end_min'] - $item['start_min']) / 60, 2);
            $hari = $item['hari'];
            $perHari[$hari]['jam_terjadwal'] = round($perHari[$hari]['jam_terjadwal'] + $durationHours, 2);
            $perHari[$hari]['sisa_jam_luang'] = max(0.0, round($dailyProductiveCapacityHours - $perHari[$hari]['jam_terjadwal'], 2));
        }

        $totalLuang = round(array_sum(array_column($perHari, 'sisa_jam_luang')), 2);
        $totalJamTugas = 0.0;

        foreach ($tugasList as $tugas) {
            $estimasi = (float) ($tugas['estimasi_jam'] ?? 0);
            if ($estimasi < 0) {
                throw new InvalidArgumentException('Estimasi jam tugas tidak boleh negatif.');
            }
            $totalJamTugas += $estimasi;
        }
        $totalJamTugas = round($totalJamTugas, 2);

        return [
            'jumlah_bentrok' => count($bentrok),
            'daftar_bentrok' => $bentrok,
            'rincian_per_hari' => $perHari,
            'total_sisa_jam_luang_mingguan' => $totalLuang,
            'total_estimasi_jam_tugas' => $totalJamTugas,
            'selisih_jam' => round($totalLuang - $totalJamTugas, 2),
            'status_beban' => $totalLuang >= $totalJamTugas ? 'TERJANGKAU' : 'OVERLOAD',
        ];
    }

    private function normalizeAndValidateJadwal(array $jadwalList): array
    {
        $result = [];

        foreach ($jadwalList as $idx => $item) {
            $nama = trim((string) ($item['nama'] ?? ''));
            $hari = ucfirst(strtolower(trim((string) ($item['hari'] ?? ''))));
            $mulai = trim((string) ($item['mulai'] ?? ''));
            $selesai = trim((string) ($item['selesai'] ?? ''));

            if ($nama === '' || !in_array($hari, self::VALID_DAYS, true)) {
                throw new InvalidArgumentException("Jadwal baris ke-" . ($idx + 1) . " memiliki nama kosong atau hari tidak valid.");
            }

            $startMin = $this->timeToMinutes($mulai);
            $endMin = $this->timeToMinutes($selesai);

            if ($endMin <= $startMin) {
                throw new InvalidArgumentException("Jam selesai ({$selesai}) harus lebih besar dari jam mulai ({$mulai}) pada '{$nama}'.");
            }

            $result[] = [
                'nama' => $nama,
                'hari' => $hari,
                'mulai' => $mulai,
                'selesai' => $selesai,
                'start_min' => $startMin,
                'end_min' => $endMin,
            ];
        }

        return $result;
    }

    private function timeToMinutes(string $time): int
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $m)) {
            throw new InvalidArgumentException("Format waktu '{$time}' tidak valid. Gunakan HH:MM (24 jam).");
        }

        return ((int) $m[1] * 60) + (int) $m[2];
    }

    private function minutesToTime(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return sprintf('%02d:%02d', $h, $m);
    }
}
