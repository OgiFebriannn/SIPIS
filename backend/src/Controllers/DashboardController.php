<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Auth, Database as DB, Request, Response};
use Sipis\Repositories\{DataLatihRepository, EvaluasiRepository, ModelRepository, PenyakitRepository, RiwayatRepository};

final class DashboardController
{
    public function index(Request $req): void
    {
        $riwayat = new RiwayatRepository();
        $penyakit = array_map(fn($p) => array_intersect_key($p, array_flip(['id', 'nama_penyakit', 'nama_latin', 'deskripsi', 'gejala', 'gambar'])),
            (new PenyakitRepository())->all());
        $model = (new ModelRepository())->aktif(false);

        if (Auth::isAdmin()) {
            $eval = (new EvaluasiRepository())->terakhir();
            [$terbaru] = $riwayat->list([], 5, 0);
            Response::ok([
                'peran'            => 'admin',
                'jumlah_penyakit'  => count($penyakit),
                'jumlah_atribut'   => (int) DB::value('SELECT COUNT(*) FROM atribut'),
                'jumlah_data_latih' => (new DataLatihRepository())->count(),
                'data_latih_per_kelas' => (new DataLatihRepository())->perKelas(),
                'jumlah_riwayat'   => $riwayat->count(),
                'jumlah_pengguna'  => (int) DB::value('SELECT COUNT(*) FROM pengguna'),
                'model_aktif'      => $model,
                'evaluasi_terakhir' => $eval ? [
                    'jenis_terpilih' => $eval['jenis_terpilih'],
                    'akurasi'        => $eval['jenis_terpilih'] === 'penuh' ? $eval['akurasi_penuh'] : $eval['akurasi_pruning'],
                    'precision'      => $eval['precision_macro'],
                    'recall'         => $eval['recall_macro'],
                    'k'              => $eval['k'],
                    'dibuat_pada'    => $eval['dibuat_pada'],
                ] : null,
                'riwayat_per_kelas' => $riwayat->perKelas(),
                'riwayat_terbaru'  => $terbaru,
                'penyakit'         => $penyakit,
            ]);
            return;
        }

        [$terbaru] = $riwayat->list(['pengguna_id' => Auth::id()], 5, 0);
        Response::ok([
            'peran'             => 'pengguna',
            'jumlah_klasifikasi' => $riwayat->count(Auth::id()),
            'per_kelas'         => $riwayat->perKelas(Auth::id()),
            'riwayat_terbaru'   => $terbaru,
            'model_tersedia'    => $model !== null,
            'penyakit'          => $penyakit,
        ]);
    }
}
