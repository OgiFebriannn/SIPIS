<?php
declare(strict_types=1);

namespace Sipis\Services;

use Sipis\Core\Database as DB;
use Sipis\Core\HttpException;
use Sipis\Repositories\{DataLatihRepository, EvaluasiRepository, ModelRepository};
use Sipis\Services\C45\CrossValidator;

/**
 * Stratified k-fold cross validation pohon penuh vs pohon pruning (subbab 2.3.8 b).
 * Pemenang (akurasi rata-rata tertinggi; seri → simpul lebih sedikit) dibangun dari
 * seluruh data latih dan dijadikan model aktif.
 */
final class EvaluasiService
{
    public function __construct(
        private ModelService $modelService = new ModelService(),
        private DataLatihRepository $dataLatih = new DataLatihRepository(),
        private EvaluasiRepository $evaluasi = new EvaluasiRepository(),
        private ModelRepository $model = new ModelRepository(),
    ) {
    }

    public function jalankan(int $userId, int $k, int $seed): array
    {
        [$kasus, $domain, $nama] = $this->modelService->bahan();
        $min = max((int) config('c45.min_data_evaluasi'), $k);
        if (count($kasus) < $min) {
            throw new HttpException(422, "Data latih belum mencukupi untuk pengujian $k-fold cross validation (minimal $min data, saat ini " . count($kasus) . ')');
        }

        $cv = (new CrossValidator($domain, $nama, (int) config('c45.m'), (float) config('c45.cf'), (float) config('c45.z')))
            ->run($kasus, $k, $seed);

        return DB::transaction(function () use ($cv, $userId, $k, $seed) {
            $this->dataLatih->setFold($cv['fold']);
            $bangun = $this->modelService->bangun($userId, 'pruning');

            $p = $cv['penuh'];
            $q = $cv['pruning'];
            $eps = 1e-9;
            if (abs($p['akurasi_rata'] - $q['akurasi_rata']) > $eps) {
                $terpilih = $p['akurasi_rata'] > $q['akurasi_rata'] ? 'penuh' : 'pruning';
                $alasan = 'Akurasi rata-rata cross validation lebih tinggi';
            } else {
                $terpilih = $bangun['penuh']['jumlah_simpul'] < $bangun['pruning']['jumlah_simpul'] ? 'penuh' : 'pruning';
                $alasan = 'Akurasi rata-rata sama; dipilih pohon dengan simpul lebih sedikit';
            }
            $this->model->setAktif($terpilih === 'penuh' ? $bangun['penuh_id'] : $bangun['pruning_id']);

            $id = $this->evaluasi->create([
                'k' => $k, 'seed' => $seed, 'jumlah_data' => $cv['jumlah_data'],
                'model_penuh_id' => $bangun['penuh_id'], 'model_pruning_id' => $bangun['pruning_id'],
                'jenis_terpilih' => $terpilih,
                'akurasi_penuh' => $p['akurasi_rata'], 'std_penuh' => $p['akurasi_std'],
                'akurasi_pruning' => $q['akurasi_rata'], 'std_pruning' => $q['akurasi_std'],
                'precision_macro' => $cv[$terpilih]['precision_macro'], 'recall_macro' => $cv[$terpilih]['recall_macro'],
                'confusion' => ['penuh' => $p['confusion'], 'pruning' => $q['confusion']],
                'per_fold' => $cv['per_fold'],
                'per_kelas' => [
                    'penuh'   => ['per_kelas' => $p['per_kelas'], 'precision_macro' => $p['precision_macro'], 'recall_macro' => $p['recall_macro'],
                                  'akurasi_gabung' => $p['akurasi_gabung'], 'jumlah_simpul' => $bangun['penuh']['jumlah_simpul']],
                    'pruning' => ['per_kelas' => $q['per_kelas'], 'precision_macro' => $q['precision_macro'], 'recall_macro' => $q['recall_macro'],
                                  'akurasi_gabung' => $q['akurasi_gabung'], 'jumlah_simpul' => $bangun['pruning']['jumlah_simpul']],
                    'alasan'  => $alasan,
                ],
                'dijalankan_oleh' => $userId,
            ]);
            return $this->evaluasi->terakhir() + ['id_baru' => $id];
        });
    }
}
