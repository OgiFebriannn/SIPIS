<?php
/**
 * Front controller REST API SIPIS. Semua request /api/* masuk ke sini.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Sipis\Controllers as C;
use Sipis\Core\{Auth, HttpException, Request, Response, Router};

$r = new Router();

// Autentikasi
$r->post('/auth/login', [C\AuthController::class, 'login'], 'publik');
$r->post('/auth/logout', [C\AuthController::class, 'logout'], 'pengguna');
$r->get('/auth/me', [C\AuthController::class, 'me'], 'pengguna');
$r->post('/auth/password', [C\AuthController::class, 'gantiPassword'], 'pengguna');

$r->get('/dashboard', [C\DashboardController::class, 'index'], 'pengguna');

// Data penyakit
$r->get('/penyakit', [C\PenyakitController::class, 'index'], 'pengguna');
$r->get('/penyakit/{id}', [C\PenyakitController::class, 'show'], 'pengguna');
$r->post('/penyakit', [C\PenyakitController::class, 'store'], 'admin');
$r->put('/penyakit/{id}', [C\PenyakitController::class, 'update'], 'admin');
$r->delete('/penyakit/{id}', [C\PenyakitController::class, 'destroy'], 'admin');
$r->post('/penyakit/{id}/gambar', [C\PenyakitController::class, 'uploadGambar'], 'admin');

// Rekomendasi
$r->get('/rekomendasi', [C\RekomendasiController::class, 'index'], 'pengguna');
$r->post('/rekomendasi', [C\RekomendasiController::class, 'store'], 'admin');
$r->put('/rekomendasi/{id}', [C\RekomendasiController::class, 'update'], 'admin');
$r->delete('/rekomendasi/{id}', [C\RekomendasiController::class, 'destroy'], 'admin');

// Atribut & nilai atribut
$r->get('/atribut', [C\AtributController::class, 'index'], 'pengguna');
$r->post('/atribut', [C\AtributController::class, 'store'], 'admin');
$r->put('/atribut/{id}', [C\AtributController::class, 'update'], 'admin');
$r->delete('/atribut/{id}', [C\AtributController::class, 'destroy'], 'admin');
$r->post('/atribut/{id}/nilai', [C\AtributController::class, 'storeNilai'], 'admin');
$r->put('/nilai-atribut/{id}', [C\AtributController::class, 'updateNilai'], 'admin');
$r->delete('/nilai-atribut/{id}', [C\AtributController::class, 'destroyNilai'], 'admin');

// Data latih
$r->get('/data-latih', [C\DataLatihController::class, 'index'], 'admin');
$r->post('/data-latih', [C\DataLatihController::class, 'store'], 'admin');
$r->post('/data-latih/ilustrasi', [C\DataLatihController::class, 'muatIlustrasi'], 'admin');
$r->put('/data-latih/{id}', [C\DataLatihController::class, 'update'], 'admin');
$r->delete('/data-latih/{id}', [C\DataLatihController::class, 'destroy'], 'admin');

// Model C4.5 & evaluasi
$r->post('/model/bangun', [C\ModelController::class, 'bangun'], 'admin');
$r->get('/model/aktif', [C\ModelController::class, 'aktif'], 'admin');
$r->get('/model/aturan', [C\ModelController::class, 'aturan'], 'admin');
$r->get('/model/aturan/export', [C\ModelController::class, 'export'], 'admin');
$r->post('/evaluasi/jalankan', [C\EvaluasiController::class, 'jalankan'], 'admin');
$r->get('/evaluasi/terakhir', [C\EvaluasiController::class, 'terakhir'], 'admin');

// Klasifikasi & riwayat
$r->post('/klasifikasi', [C\KlasifikasiController::class, 'klasifikasi'], 'pengguna');
$r->post('/riwayat', [C\KlasifikasiController::class, 'simpan'], 'pengguna');
$r->get('/riwayat', [C\KlasifikasiController::class, 'riwayat'], 'pengguna');
$r->get('/riwayat/{id}', [C\KlasifikasiController::class, 'detail'], 'pengguna');

// Laporan & pengguna
$r->get('/laporan', [C\LaporanController::class, 'index'], 'admin');
$r->get('/pengguna', [C\PenggunaController::class, 'index'], 'admin');
$r->post('/pengguna', [C\PenggunaController::class, 'store'], 'admin');
$r->put('/pengguna/{id}', [C\PenggunaController::class, 'update'], 'admin');
$r->delete('/pengguna/{id}', [C\PenggunaController::class, 'destroy'], 'admin');

try {
    Auth::startSession();
    $r->dispatch(Request::fromGlobals());
} catch (HttpException $e) {
    Response::error($e->status, $e->getMessage(), $e->errors);
} catch (\PDOException $e) {
    error_log('[SIPIS] ' . $e->getMessage());
    $pesan = str_contains($e->getMessage(), 'Unknown database') || str_contains($e->getMessage(), 'connection')
        ? 'Database belum siap. Jalankan backend/database/schema.sql dan seed.php.'
        : 'Terjadi kesalahan pada server';
    Response::error(500, $pesan);
} catch (\Throwable $e) {
    error_log('[SIPIS] ' . $e);
    Response::error(500, 'Terjadi kesalahan pada server');
}
