<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Utilitas\HitungUlangStockController;
use App\Http\Controllers\Utilitas\HitungUlangHppController;
use App\Http\Controllers\Utilitas\PostingController;
use App\Http\Controllers\Utilitas\TutupBukuController;
use App\Http\Controllers\Utilitas\AktivitasPemakaiController;

Route::middleware('auth')->group(function () {
    Route::get('/hitungulangstock', [HitungUlangStockController::class, 'index']);
    Route::post('/hitungulangstockproses', [HitungUlangStockController::class, 'proses']);

    Route::get('/hitungulanghpp', [HitungUlangHppController::class, 'index']);
    Route::post('/hitungulanghppmulai', [HitungUlangHppController::class, 'mulai']);
    Route::post('/hitungulanghppdaftar', [HitungUlangHppController::class, 'daftar']);
    Route::post('/hitungulanghppjalankan', [HitungUlangHppController::class, 'jalankan']);
    Route::post('/hitungulanghppselesai', [HitungUlangHppController::class, 'selesai']);
    Route::get('/hitungulanghppstockminus', [HitungUlangHppController::class, 'stockMinus']);
    Route::post('/hitungulanghppcekminusmulai', [HitungUlangHppController::class, 'cekMinusMulai']);
    Route::post('/hitungulanghppcekminus', [HitungUlangHppController::class, 'cekMinus']);

    Route::get('/posting', [PostingController::class, 'index']);
    Route::post('/postingproses', [PostingController::class, 'proses']);

    Route::get('/tutupbuku', [TutupBukuController::class, 'index']);
    Route::post('/tutupbukusemua', [TutupBukuController::class, 'prosesSemua']);
    Route::post('/tutupbukuselisihkurs', [TutupBukuController::class, 'prosesSelisihKurs']);
    Route::post('/tutupbukuaktiva', [TutupBukuController::class, 'prosesAktiva']);
    Route::post('/tutupbukuhitungulangneraca', [TutupBukuController::class, 'prosesHitungUlangNeraca']);
    Route::post('/tutupbukuhpprugilaba', [TutupBukuController::class, 'prosesHppRugiLaba']);
    Route::post('/tutupbukudashboard', [TutupBukuController::class, 'prosesDashboard']);

    Route::get('/aktivitaspemakai', [AktivitasPemakaiController::class, 'index']);
    Route::get('/aktivitaspemakailistselect', [AktivitasPemakaiController::class, 'listSelect']);
    Route::get('/aktivitaspemakailoadall', [AktivitasPemakaiController::class, 'loadAll']);
});
