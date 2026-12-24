<?php

use App\Enums\Peran;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\IsiController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\StandarController;
use App\Models\MeasurementItem;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->to(auth()->user()?->beranda() ?? route('login')))->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'buka'])->name('login');
    Route::post('/masuk', [MasukController::class, 'masuk'])->name('masuk');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [MasukController::class, 'keluar'])->name('keluar');
    Route::get('/hasil', [HasilController::class, 'daftar'])->name('hasil');
    Route::get('/hasil/{modul:slug}', [HasilController::class, 'modul'])->name('hasil.modul');
    Route::get('/pratinjau/{kuesioner}', [IsiController::class, 'pratinjau'])->name('pratinjau');
    Route::get('/standar', StandarController::class)->name('standar');
    Route::view('/standar/cara-hitung', 'standar.hitungan')->can('viewAny', MeasurementItem::class)->name('standar.hitungan');
    Route::view('/kerja', 'kerja')->name('kerja')
        ->middleware('role:'.implode('|', [Peran::Assessor->value, Peran::SiteAdmin->value, Peran::SuperAdmin->value]));
});
