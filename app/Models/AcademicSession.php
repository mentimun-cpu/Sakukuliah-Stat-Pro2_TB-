<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'fitur',
        'judul_sesi',
        'input_utama',
        'input_sekunder',
        'hasil_terstruktur',
        'hasil_akhir',
        'status',
        'latency_ms',
        'estimasi_token',
        'dari_cache',
    ];

    protected $casts = [
        'hasil_terstruktur' => 'array',
        'dari_cache' => 'boolean',
    ];

    public function evaluationLogs(): HasMany
    {
        return $this->hasMany(EvaluationLog::class);
    }
}