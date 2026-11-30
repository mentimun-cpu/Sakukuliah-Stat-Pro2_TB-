<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'fitur',
        'step_name',
        'prompt_version',
        'model_name',
        'is_valid_schema',
        'retry_count',
        'cache_hit',
        'latency_ms',
        'input_tokens_est',
        'output_tokens_est',
        'cost_usd_est',
        'notes',
    ];

    protected $casts = [
        'is_valid_schema' => 'boolean',
        'cache_hit' => 'boolean',
        'cost_usd_est' => 'float',
    ];
}
