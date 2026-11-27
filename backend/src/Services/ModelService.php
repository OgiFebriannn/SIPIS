<?php
declare(strict_types=1);

namespace Sipis\Services;

use Sipis\Core\Database as DB;
use Sipis\Core\HttpException;
use Sipis\Repositories\{AtributRepository, DataLatihRepository, ModelRepository};
use Sipis\Services\C45\{Classifier, Pruner, RuleExtractor, TreeBuilder};

/** Membangun pohon C4.5 (penuh + pruning) dari data latih di database dan menyimpannya. */
final class ModelService
{
    public function __construct(
        private AtributRepository $atribut = new AtributRepository(),
        private DataLatihRepository $dataLatih = new DataLatihRepository(),
        private ModelRepository $model = new ModelRepository(),
    ) {
    }

    /** Bahan pelatihan: [kasus, domain, namaAtribut]. */
    public function bahan(): array
    {
        $kasus = $this->dataLatih->semuaKasus($this->atribut->kodePerKolom());
        return [$kasus, $this->atribut->domain(), $this->atribut->namaAtribut()];
    }

    /**
     * Bangun pohon penuh & pruning dari seluruh data latih, simpan keduanya.
     * @param string $aktifkan 'pruning' | 'penuh'
     * @return array{penuh_id:int, pruning_id:int, penuh:array, pruning:array, info:?string}
     */
    public function bangun(int $userId, string $aktifkan = 'pruning'): array
    {
        [$kasus, $domain, $nama] = $this->bahan();
        $min = (int) config('c45.min_data_bangun');
        if (count($kasus) < $min) {
            throw new HttpException(422, "Data latih belum cukup untuk membangun pohon (minimal $min data, saat ini " . count($kasus) . ')');
        }

        $build = (new TreeBuilder($domain, $nama, (int) config('c45.m')))->build($kasus);
        $pr = (new Pruner((float) config('c45.cf'), (float) config('c45.z'), $nama))->prune($build['pohon']);
        $penuhDitandai = Pruner::tandai($build['pohon'], $pr['dipangkas']);

        $perhitungan = [
            'parameter' => ['m' => config('c45.m'), 'cf' => config('c45.cf'), 'z' => config('c45.z')],
            'simpul'    => $build['perhitungan'],
            'pruning'   => $pr['catatan'],
        ];

        $paket = [];
        foreach (['penuh' => $build['pohon'], 'pruning' => $pr['pohon']] as $jenis => $pohon) {
            [$simpul, $daun] = TreeBuilder::hitung($pohon);
            $benar = 0;
            foreach ($kasus as $k) {
                if (Classifier::classify($pohon, $k)['kelas'] === $k['kelas']) {
                    $benar++;
                }
            }
            $paket[$jenis] = [
                'jenis'         => $jenis,
                'jumlah_data'   => count($kasus),
                'jumlah_simpul' => $simpul,
                'jumlah_daun'   => $daun,
                'akurasi_latih' => $benar / count($kasus),
                'pohon'         => $jenis === 'penuh' ? $penuhDitandai : $pohon,
                'perhitungan'   => $jenis === 'pruning' ? $perhitungan + ['pohon_penuh' => $penuhDitandai] : $perhitungan,
                'dibuat_oleh'   => $userId,
                'aturan'        => RuleExtractor::extract($pohon),
            ];
        }

        $ids = DB::transaction(function () use ($paket, $aktifkan) {
            $ids = [];
            foreach ($paket as $jenis => $p) {
                $ids[$jenis] = $this->model->create($p, $p['aturan']);
            }
            $this->model->setAktif($ids[$aktifkan]);
            return $ids;
        });
        $this->model->bersihkan(array_values($ids)); // model yang baru dibuat tidak ikut dibersihkan

        $info = null;
        if ($build['pohon']['tipe'] === 'daun') {
            $info = "Seluruh data latih berkelas {$build['pohon']['kelas']} sehingga pohon hanya terdiri atas satu daun";
        }

        return ['penuh_id' => $ids['penuh'], 'pruning_id' => $ids['pruning'], 'penuh' => $paket['penuh'], 'pruning' => $paket['pruning'], 'info' => $info];
    }

    /** Model aktif lengkap untuk halaman Model C4.5. */
    public function aktif(): array
    {
        $m = $this->model->aktif();
        if (!$m) {
            throw new HttpException(422, 'Model belum tersedia. Bangun pohon keputusan terlebih dahulu.');
        }
        $perhitungan = $m['perhitungan'] ?? [];
        $pohonPenuh = $perhitungan['pohon_penuh'] ?? null;
        unset($perhitungan['pohon_penuh']);
        $pohon = $m['pohon'];
        unset($m['pohon'], $m['perhitungan']);
        return [
            'model'       => $m,
            'pohon'       => $pohon,
            'pohon_penuh' => $m['jenis'] === 'pruning' ? $pohonPenuh : null,
            'aturan'      => $this->model->aturan($m['id']),
            'perhitungan' => $perhitungan,
            'atribut'     => $this->atribut->namaAtribut(),
        ];
    }
}
