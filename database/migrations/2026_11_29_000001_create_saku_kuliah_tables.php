<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draft_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('judul_draf');
            $table->longText('draf_tulisan');
            $table->json('extracted_claims_json')->nullable();
            $table->json('critique_json')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, VALID, ERROR
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('schedule_plans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_minggu');
            $table->json('jadwal_tetap_json');
            $table->json('daftar_tugas_json');
            $table->json('hasil_kalkulasi_json')->nullable();
            $table->json('rencana_ai_json')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, VALID, ERROR
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('evaluation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('fitur'); // bedah_draf | rencana_minggu
            $table->string('step_name');
            $table->string('prompt_version')->default('v1');
            $table->string('model_name');
            $table->boolean('is_valid_schema')->default(false);
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->boolean('cache_hit')->default(false);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->unsignedInteger('input_tokens_est')->default(0);
            $table->unsignedInteger('output_tokens_est')->default(0);
            $table->decimal('cost_usd_est', 10, 6)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_logs');
        Schema::dropIfExists('schedule_plans');
        Schema::dropIfExists('draft_reviews');
    }
};
