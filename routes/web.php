<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - AksaraScan
|--------------------------------------------------------------------------
| Seluruh rute halaman utama AksaraScan serta endpoint proxy menuju
| backend Computer Vision Python Flask (OpenCV + TensorFlow/Keras).
*/

Route::controller(PageController::class)->group(function () {
    Route::get('/', 'beranda')->name('beranda');
    Route::get('/scan', 'scan')->name('scan');
    Route::get('/belajar', 'belajar')->name('belajar');
    Route::get('/kuis', 'kuis')->name('kuis');
    Route::get('/tentang', 'tentang')->name('tentang');
    Route::get('/riwayat', 'riwayat')->name('riwayat');
});

Route::controller(ScanController::class)->group(function () {
    Route::get('/scan/status', 'status')->name('scan.status');
    Route::post('/scan/predict', 'predict')->name('scan.predict');
});
