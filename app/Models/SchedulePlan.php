<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchedulePlan extends Model
{
    protected $fillable = [
        'nama_minggu',
        'jadwal_tetap_json',
        'daftar_tugas_json',
        'hasil_kalkulasi_json',
        'rencana_ai_json',
        'status',
        'error_message',
    ];

    protected $casts = [
        'jadwal_tetap_json' => 'array',
        'daftar_tugas_json' => 'array',
        'hasil_kalkulasi_json' => 'array',
        'rencana_ai_json' => 'array',
    ];
}
