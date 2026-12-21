<?php

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\ResearchController;
use Illuminate\Support\Facades\Route;

Route::controller(ResearchController::class)->group(function () {
    Route::get('/', 'home')->name('beranda');
    Route::get('/klasifikasi', 'classification')->name('klasifikasi');
    Route::get('/sampel/{id}', 'sample')->name('sampel');
    Route::get('/model', 'models')->name('model');
    Route::get('/evaluasi', 'evaluation')->name('evaluasi');
    Route::get('/tentang', 'about')->name('tentang');
    Route::get('/grafik/{id}', 'figure')->name('grafik');
});
Route::post('/klasifikasi', AnalysisController::class)->middleware('throttle:30,1')->name('analisis');
