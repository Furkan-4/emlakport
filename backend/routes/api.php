<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\IlanController;
use App\Http\Controllers\FotoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Emlak Sitesi
|--------------------------------------------------------------------------
*/

// ─── PUBLIC ROUTES ──────────────────────────────────────────────────────────

// Auth
Route::post('/giris', [AuthController::class, 'giris']);

// İlanlar (public)
Route::get('/ilanlar',          [IlanController::class, 'index']);
Route::get('/ilanlar/one-cikanlar', [IlanController::class, 'oneCikanlar']);
Route::get('/ilanlar/{id}',     [IlanController::class, 'show'])->where('id', '[0-9]+');

// ─── PROTECTED ROUTES (Sanctum + EmlakciAuth) ────────────────────────────────

Route::middleware(['auth:sanctum', 'emlakci.auth'])->group(function () {

    // Auth
    Route::post('/cikis',          [AuthController::class, 'cikis']);
    Route::get('/profil',          [AuthController::class, 'profil']);
    Route::post('/profil/guncelle', [AuthController::class, 'profilGuncelle']);

    // Panel
    Route::get('/panel/istatistikler', [IlanController::class, 'istatistikler']);
    Route::get('/panel/ilanlar',       [IlanController::class, 'benimIlanlarim']);

    // İlan CRUD
    Route::post('/ilanlar',              [IlanController::class, 'store']);
    Route::put('/ilanlar/{id}',          [IlanController::class, 'update'])->where('id', '[0-9]+');
    Route::delete('/ilanlar/{id}',       [IlanController::class, 'destroy'])->where('id', '[0-9]+');
    Route::patch('/ilanlar/{id}/durum',  [IlanController::class, 'durumDegistir'])->where('id', '[0-9]+');

    // Foto yönetimi
    Route::post('/ilanlar/{ilanId}/fotolar',              [FotoController::class, 'store'])->where('ilanId', '[0-9]+');
    Route::delete('/fotolar/{fotoId}',                    [FotoController::class, 'destroy'])->where('fotoId', '[0-9]+');
    Route::put('/ilanlar/{ilanId}/fotolar/sira',          [FotoController::class, 'sirayiGuncelle'])->where('ilanId', '[0-9]+');
});
