<?php

use App\Http\Controllers\SakuKuliahController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SakuKuliahController::class, 'index'])->name('sakukuliah.index');
Route::post('/bedah-draf', [SakuKuliahController::class, 'analyzeDraft'])->name('sakukuliah.draft');
Route::post('/rencana-minggu', [SakuKuliahController::class, 'planSchedule'])->name('sakukuliah.schedule');
