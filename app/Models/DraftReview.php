<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DraftReview extends Model
{
    protected $fillable = [
        'judul_draf',
        'draf_tulisan',
        'extracted_claims_json',
        'critique_json',
        'status',
        'error_message',
    ];

    protected $casts = [
        'extracted_claims_json' => 'array',
        'critique_json' => 'array',
    ];
}
