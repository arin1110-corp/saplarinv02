<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ModulPerencanaan\DashboardController;
use App\Http\Controllers\ModulPerencanaan\RKAController;
use App\Http\Controllers\ModulPerencanaan\DelegasiController;
use App\Http\Controllers\ModulPerencanaan\ImportRKAController;
use App\Http\Controllers\ModulPerencanaan\PerencanaanTerverifikasiController;
use App\Http\Controllers\ModulPerencanaan\AnalisisAnggaranController;

Route::prefix('perencanaan')
    ->name('perencanaan.')
    ->middleware(['pegawai.session', 'perencanaan.role'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/analisis-anggaran', [AnalisisAnggaranController::class, 'index'])->name('analisis-anggaran.index');


            /*
|--------------------------------------------------------------------------
| PERENCANAAN TERVERIFIKASI
|--------------------------------------------------------------------------
*/

            Route::prefix('perencanaan-terverifikasi')
                ->name('terverifikasi.')
                ->controller(PerencanaanTerverifikasiController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/{uid}', 'show')->name('show');
                });
        /*
        |--------------------------------------------------------------------------
        | RKA - DAPAT DIAKSES ADMIN FULL DAN OPERATOR
        |--------------------------------------------------------------------------
        */

        Route::prefix('rka')
            ->name('rka.')
            ->group(function () {
                Route::get('/', [RKAController::class, 'index'])->name('index');

                Route::get('/import', [ImportRKAController::class, 'create'])->name('create');

                Route::post('/import', [ImportRKAController::class, 'store'])->name('store');

                Route::get('/{uid}/download', [RKAController::class, 'download'])->name('download');

                Route::get('/{uid}', [RKAController::class, 'show'])->name('show');
            });

        /*
        |--------------------------------------------------------------------------
        | KHUSUS ADMIN FULL
        |--------------------------------------------------------------------------
        */

        Route::middleware('perencanaan.admin')->group(function () {
            Route::get('/delegasi', [DelegasiController::class, 'index'])->name('delegasi.index');

            Route::post('/delegasi', [DelegasiController::class, 'store'])->name('delegasi.store');

            Route::patch('/delegasi/{id}/cabut', [DelegasiController::class, 'revoke'])->name('delegasi.revoke');

            /*
            |--------------------------------------------------------------------------
            | VERIFIKASI RKA
            |--------------------------------------------------------------------------
            */

            Route::prefix('rka')
                ->name('rka.')
                ->group(function () {
                    Route::put('/{uid}/detail', [RKAController::class, 'updateDetail'])->name('detail.update');

                    Route::post('/{uid}/minta-perbaikan', [RKAController::class, 'mintaPerbaikan'])->name('perbaikan');

                    Route::post('/{uid}/verifikasi', [RKAController::class, 'verifikasi'])->name('verifikasi');

                    Route::post('/{uid}/tolak', [RKAController::class, 'tolak'])->name('tolak');
                    Route::post('/{uid}/reparse', [ImportRKAController::class, 'reparse'])->name('reparse');
                });
        });

        /*
        |--------------------------------------------------------------------------
        | KHUSUS OPERATOR
        |--------------------------------------------------------------------------
        */

        Route::middleware('perencanaan.operator')->group(function () {
            Route::get('/tugas-saya', [DelegasiController::class, 'tugasSaya'])->name('tugas.index');

            Route::get('/tugas-saya/{id}', [DelegasiController::class, 'detailTugas'])->name('tugas.detail');
        });
    });