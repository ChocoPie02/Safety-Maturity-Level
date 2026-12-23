<?php

use App\Http\Controllers\IsiController;
use Illuminate\Support\Facades\Route;

// Halaman responden: tanpa sesi dan cookie, sehingga kiriman tetap diterima walau halaman dibuka lama tanpa sinyal.
Route::get('/k/{token}', [IsiController::class, 'buka'])->name('isi');
Route::post('/k/{token}/kenal', [IsiController::class, 'kenal'])->middleware('throttle:kenal')->name('isi.kenal');
Route::post('/k/{token}', [IsiController::class, 'kirim'])->middleware('throttle:kirim')->name('isi.kirim');
