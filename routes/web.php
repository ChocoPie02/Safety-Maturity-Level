<?php

use App\Enums\Peran;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\HasilSmlController;
use App\Http\Controllers\IsiController;
use App\Http\Controllers\Kerja\BerandaController;
use App\Http\Controllers\Kerja\DokumenController;
use App\Http\Controllers\Kerja\IsianController;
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
    Route::get('/hasil/kuesioner/{kuesioner}', [HasilController::class, 'dashboard'])->whereNumber('kuesioner')->name('dashboard');
    Route::prefix('/hasil/sml/{periode}')->whereNumber('periode')->controller(HasilSmlController::class)->group(function () {
        Route::get('/', 'periode')->name('hasil.periode');
        Route::get('/parameter/{kode}', 'parameter')->name('hasil.parameter');
        Route::put('/program/{program}', 'program')->name('hasil.program');
        Route::get('/laporan.pdf', 'pdf')->name('hasil.pdf');
        Route::get('/rekap.xlsx', 'rekap')->name('hasil.rekap');
    });
    Route::get('/pratinjau/{kuesioner}', [IsiController::class, 'pratinjau'])->name('pratinjau');
    Route::get('/standar', StandarController::class)->name('standar');
    Route::view('/standar/cara-hitung', 'standar.hitungan')->can('viewAny', MeasurementItem::class)->name('standar.hitungan');

    Route::middleware('role:'.implode('|', [Peran::Assessor->value, Peran::SiteAdmin->value, Peran::SuperAdmin->value]))->group(function () {
        Route::get('/kerja', [BerandaController::class, 'daftar'])->name('kerja');
        Route::get('/kerja/periode/{periode}', [BerandaController::class, 'periode'])->name('kerja.periode');
        Route::post('/kerja/periode/{periode}/isian', [BerandaController::class, 'mulai'])->name('kerja.mulai');
        Route::get('/kerja/latihan/{latihan}', [BerandaController::class, 'latihan'])->name('kerja.latihan');

        Route::get('/kerja/periode/{periode}/dokumen', [DokumenController::class, 'cari'])->name('kerja.dokumen');
        Route::post('/kerja/periode/{periode}/dokumen', [DokumenController::class, 'simpan']);
        Route::get('/kerja/periode/{periode}/audit-smkp', [DokumenController::class, 'smkp'])->name('kerja.smkp');
        Route::post('/kerja/periode/{periode}/audit-smkp', [DokumenController::class, 'simpanSmkp']);
        Route::get('/dokumen/{dokumen}', [DokumenController::class, 'buka'])->name('dokumen');
        Route::get('/kerja/foto/{foto}', [DokumenController::class, 'foto'])->name('kerja.foto');

        Route::prefix('/kerja/isian/{isian}')->controller(IsianController::class)->group(function () {
            Route::get('/', 'buka')->name('kerja.isian');
            Route::put('/', 'umum');
            Route::delete('/', 'hapus');
            Route::post('/kirim', 'kirim');
            Route::post('/na', 'na')->name('kerja.na');
            Route::post('/dokumen-lalu', 'pakaiLalu')->name('kerja.lalu');
            Route::put('/butir/{butir}', 'butir')->whereNumber('butir')->name('kerja.butir');
            Route::post('/butir/{butir}/foto', 'foto')->whereNumber('butir')->name('kerja.butir.foto');
            Route::delete('/foto/{foto}', 'hapusFoto');
            Route::post('/butir/{butir}/dokumen', 'pasangDokumen')->whereNumber('butir')->name('kerja.butir.dokumen');
            Route::delete('/butir/{butir}/dokumen/{dokumen}', 'lepasDokumen')->whereNumber(['butir', 'dokumen']);
        });
    });
});
