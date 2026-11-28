<?php

use App\Http\Middleware\LocalPreview;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');
Route::view('/login', 'auth.login')->name('login');

// The two role areas are previewable locally while authentication is being developed.
Route::middleware(LocalPreview::class)->group(function () {
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        Route::view('/penyakit', 'admin.penyakit.index')->name('penyakit.index');
        Route::view('/rekomendasi', 'admin.rekomendasi.index')->name('rekomendasi.index');
        Route::view('/atribut', 'admin.atribut.index')->name('atribut.index');
        Route::view('/data-latih', 'admin.data-latih.index')->name('data-latih.index');
        Route::view('/model/pohon', 'admin.model.pohon')->name('model.pohon');
        Route::view('/model/aturan', 'admin.model.aturan')->name('model.aturan');
        Route::view('/evaluasi', 'admin.evaluasi.index')->name('evaluasi.index');
        Route::view('/riwayat', 'admin.riwayat.index')->name('riwayat.index');
        Route::view('/riwayat/detail', 'admin.riwayat.show')->name('riwayat.show');
        Route::view('/laporan', 'admin.laporan.index')->name('laporan.index');
        Route::view('/pengguna', 'admin.pengguna.index')->name('pengguna.index');
    });

    Route::prefix('pengguna')->name('pengguna.')->group(function () {
        Route::view('/', 'pengguna.dashboard')->name('dashboard');
        Route::view('/klasifikasi', 'pengguna.klasifikasi.pilih-penyakit')->name('klasifikasi.pilih-penyakit');
        Route::view('/klasifikasi/kondisi-kebun', 'pengguna.klasifikasi.kondisi-kebun')->name('klasifikasi.kondisi-kebun');
        Route::view('/klasifikasi/hasil', 'pengguna.klasifikasi.hasil')->name('klasifikasi.hasil');
        Route::view('/riwayat', 'pengguna.riwayat.index')->name('riwayat.index');
        Route::view('/riwayat/detail', 'pengguna.riwayat.show')->name('riwayat.show');
    });
});
