<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('fitur'); // 'bedah_draf' atau 'rencana_mingguan'
            $table->string('judul_sesi');
            $table->longText('input_utama');
            $table->longText('input_sekunder')->nullable();
            $table->json('hasil_terstruktur')->nullable();
            $table->longText('hasil_akhir')->nullable();
            $table->string('status')->default('SUCCESS'); // SUCCESS, FALLBACK, ERROR
            $table->integer('latency_ms')->default(0);
            $table->integer('estimasi_token')->default(0);
            $table->boolean('dari_cache')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_sessions');
    }
};