<?php

use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\MasukController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\PerangkatController;
use App\Http\Controllers\KeamananController;
use App\Http\Controllers\ObrolanController;
use App\Http\Controllers\PublikController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');

Route::prefix('api')->middleware(['perangkat', 'throttle:600,1'])->group(function () {
    Route::get('status', [PublikController::class, 'status']);
    Route::post('mulai', [PublikController::class, 'mulai']);
    Route::post('batal', [PublikController::class, 'batal']);
    Route::post('denyut', [PublikController::class, 'denyut']);
    Route::post('keluar', [PublikController::class, 'keluar']);

    Route::post('sinyal', [ObrolanController::class, 'sinyal']);
    Route::post('keadaan', [ObrolanController::class, 'keadaan']);
    Route::post('pesan', [ObrolanController::class, 'pesan'])->middleware('throttle:40,1,pesan');
    Route::post('ketik', [ObrolanController::class, 'ketik']);
    Route::post('tersambung', [ObrolanController::class, 'tersambung']);
    Route::post('akhiri', [ObrolanController::class, 'akhiri']);
    Route::post('nilai', [ObrolanController::class, 'nilai']);

    Route::get('blokir', [KeamananController::class, 'daftarBlokir']);
    Route::post('blokir', [KeamananController::class, 'blokir']);
    Route::delete('blokir/{id}', [KeamananController::class, 'bukaBlokir'])->whereNumber('id');
    Route::post('lapor', [KeamananController::class, 'lapor'])->middleware('throttle:10,1,lapor');
    Route::post('banding', [KeamananController::class, 'banding']);
    Route::post('hapus-data', [KeamananController::class, 'hapus']);
});

Route::prefix('admin')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('masuk', [MasukController::class, 'form'])->name('login');
        Route::post('masuk', [MasukController::class, 'masuk']);
    });

    Route::middleware('auth:web')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/laporan');
        Route::post('keluar', [MasukController::class, 'keluar'])->name('keluar');

        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('laporan/{laporan}', [LaporanController::class, 'detail'])->name('laporan.detail');
        Route::post('laporan/{laporan}', [LaporanController::class, 'putuskan'])->name('laporan.putuskan');
        Route::get('banding/{banding}', [LaporanController::class, 'banding'])->name('banding');
        Route::post('banding/{banding}', [LaporanController::class, 'putuskanBanding'])->name('banding.putuskan');
        Route::get('klip/{laporan}/{n}', [LaporanController::class, 'klip'])->whereNumber('n')->name('klip');

        Route::get('perangkat', [PerangkatController::class, 'index'])->name('perangkat');
        Route::get('perangkat/{perangkat}', [PerangkatController::class, 'detail'])->name('perangkat.detail');
        Route::post('perangkat/{perangkat}/tahan', [PerangkatController::class, 'tahan'])->name('perangkat.tahan');
        Route::post('perangkat/{perangkat}/cabut', [PerangkatController::class, 'cabut'])->name('perangkat.cabut');

        Route::get('pemakaian', [PengaturanController::class, 'pemakaian'])->name('pemakaian');
        Route::get('pengaturan/{halaman?}', [PengaturanController::class, 'index'])->whereIn('halaman', ['tutup', 'catatan'])->name('pengaturan');
        Route::post('tutup', [PengaturanController::class, 'tutup'])->name('tutup');
        Route::post('buka-lagi', [PengaturanController::class, 'bukaLagi'])->name('buka');
    });
});
