<?php

use App\Http\Controllers\SakuKuliahController;
use Illuminate\Support\Facades\Route;

// Redirect halaman utama ke dashboard
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Navigasi Utama
Route::get('/dashboard', [SakuKuliahController::class, 'dashboard'])->name('dashboard');
Route::get('/arguments', [SakuKuliahController::class, 'arguments'])->name('arguments.index');
Route::get('/tasks',     [SakuKuliahController::class, 'tasks'])->name('tasks.index');
Route::get('/expenses',  [SakuKuliahController::class, 'expenses'])->name('expenses.index');

// Rute Proses AI
Route::get('/saku-kuliah', [SakuKuliahController::class, 'index'])->name('sakukuliah.index');
Route::post('/bedah-draf', [SakuKuliahController::class, 'prosesDraf'])
    ->middleware('throttle:15,1')
    ->name('sakukuliah.draf');
Route::post('/rencana-mingguan', [SakuKuliahController::class, 'prosesJadwal'])
    ->middleware('throttle:15,1')
    ->name('sakukuliah.jadwal');

// Rute Hapus Riwayat Sesi (Draft / Rencana Mingguan)
Route::delete('/sesi/{session}', [SakuKuliahController::class, 'destroySession'])
    ->name('sakukuliah.session.destroy');
