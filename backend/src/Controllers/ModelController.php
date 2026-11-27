<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Auth, HttpException, Request, Response};
use Sipis\Repositories\ModelRepository;
use Sipis\Services\ModelService;

final class ModelController
{
    public function bangun(Request $req): void
    {
        $hasil = (new ModelService())->bangun(Auth::id());
        $aktif = (new ModelService())->aktif();
        Response::ok($aktif + [
            'info'      => $hasil['info'],
            'ringkasan' => [
                'penuh'   => array_intersect_key($hasil['penuh'], array_flip(['jumlah_simpul', 'jumlah_daun', 'akurasi_latih'])),
                'pruning' => array_intersect_key($hasil['pruning'], array_flip(['jumlah_simpul', 'jumlah_daun', 'akurasi_latih'])),
            ],
        ]);
    }

    public function aktif(Request $req): void
    {
        Response::ok((new ModelService())->aktif());
    }

    public function aturan(Request $req): void
    {
        $m = (new ModelRepository())->aktif(false) ?? throw new HttpException(422, 'Model belum tersedia. Bangun pohon keputusan terlebih dahulu.');
        Response::ok((new ModelRepository())->aturan($m['id'], $req->query('kelas') ?: null), ['model' => $m]);
    }

    public function export(Request $req): void
    {
        $m = (new ModelRepository())->aktif(false) ?? throw new HttpException(422, 'Model belum tersedia. Bangun pohon keputusan terlebih dahulu.');
        $rows = array_map(fn($a) => [$a['no_aturan'], $a['kondisi_teks'], $a['kelas_prioritas'], $a['jumlah_data'], $a['jumlah_salah']],
            (new ModelRepository())->aturan($m['id']));
        Response::csv('aturan-c45-model-' . $m['id'] . '.csv', ['Aturan', 'Kondisi', 'Kelas Prioritas', 'Jumlah Data', 'Jumlah Salah'], $rows);
    }
}
