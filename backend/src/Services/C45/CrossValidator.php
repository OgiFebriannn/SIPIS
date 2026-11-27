<?php
declare(strict_types=1);

namespace Sipis\Services\C45;

/**
 * Stratified k-fold cross validation (subbab 2.3.8 b): pohon penuh dan pohon pruning
 * diuji pada lipatan yang sama.
 */
final class CrossValidator
{
    public function __construct(
        private array $domain,
        private array $namaAtribut = [],
        private int $m = 2,
        private float $cf = 0.25,
        private float $z = 0.69,
    ) {
    }

    /**
     * Pembagian lipatan deterministik. $kasus wajib punya 'id'.
     * @return array<int|string, int> [id kasus => nomor fold 1..k]
     */
    public static function bagiFold(array $kasus, int $k, int $seed): array
    {
        $perKelas = [];
        foreach ($kasus as $c) {
            $perKelas[$c['kelas']][] = $c['id'];
        }
        mt_srand($seed);
        $fold = [];
        $giliran = 0;
        foreach (Entropy::KELAS as $kelas) {
            $ids = $perKelas[$kelas] ?? [];
            sort($ids);
            for ($i = count($ids) - 1; $i > 0; $i--) { // Fisher–Yates
                $j = mt_rand(0, $i);
                [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            }
            foreach ($ids as $id) {
                $fold[$id] = ($giliran % $k) + 1;
                $giliran++;
            }
        }
        mt_srand(); // kembalikan generator ke keadaan acak
        return $fold;
    }

    public function run(array $kasus, int $k, int $seed): array
    {
        $fold = self::bagiFold($kasus, $k, $seed);
        $kosong = fn() => array_fill_keys(Entropy::KELAS, array_fill_keys(Entropy::KELAS, 0));
        $confusion = ['penuh' => $kosong(), 'pruning' => $kosong()];
        $perFold = [];

        $builder = new TreeBuilder($this->domain, $this->namaAtribut, $this->m);
        $pruner = new Pruner($this->cf, $this->z, $this->namaAtribut);

        for ($f = 1; $f <= $k; $f++) {
            $latih = [];
            $uji = [];
            foreach ($kasus as $c) {
                if ($fold[$c['id']] === $f) {
                    $uji[] = $c;
                } else {
                    $latih[] = $c;
                }
            }
            if (!$uji) {
                continue;
            }
            $penuh = $builder->build($latih)['pohon'];
            $pruning = $pruner->prune($penuh)['pohon'];
            $benar = ['penuh' => 0, 'pruning' => 0];
            foreach ($uji as $c) {
                foreach (['penuh' => $penuh, 'pruning' => $pruning] as $jenis => $pohon) {
                    $prediksi = Classifier::classify($pohon, $c)['kelas'];
                    $confusion[$jenis][$c['kelas']][$prediksi]++;
                    if ($prediksi === $c['kelas']) {
                        $benar[$jenis]++;
                    }
                }
            }
            $perFold[] = [
                'fold'            => $f,
                'n_latih'         => count($latih),
                'n_uji'           => count($uji),
                'akurasi_penuh'   => $benar['penuh'] / count($uji),
                'akurasi_pruning' => $benar['pruning'] / count($uji),
            ];
        }

        $hasil = ['k' => $k, 'seed' => $seed, 'jumlah_data' => count($kasus), 'fold' => $fold, 'per_fold' => $perFold];
        foreach (['penuh', 'pruning'] as $jenis) {
            $akurasi = array_column($perFold, "akurasi_$jenis");
            $hasil[$jenis] = [
                'confusion'      => $confusion[$jenis],
                'akurasi_rata'   => $akurasi ? array_sum($akurasi) / count($akurasi) : 0.0,
                'akurasi_std'    => self::stdSampel($akurasi),
                'akurasi_gabung' => self::akurasi($confusion[$jenis]),
            ] + self::metrik($confusion[$jenis]);
        }
        return $hasil;
    }

    /** Persamaan (2.7): accuracy dari confusion matrix gabungan. */
    public static function akurasi(array $cm): float
    {
        $n = 0;
        $benar = 0;
        foreach ($cm as $aktual => $baris) {
            $n += array_sum($baris);
            $benar += $baris[$aktual] ?? 0;
        }
        return $n ? $benar / $n : 0.0;
    }

    /** Persamaan (2.8)–(2.9): precision & recall per kelas dan rata-rata (macro). */
    public static function metrik(array $cm): array
    {
        $perKelas = [];
        foreach (Entropy::KELAS as $c) {
            $tp = $cm[$c][$c];
            $fp = 0;
            $fn = 0;
            foreach (Entropy::KELAS as $lain) {
                if ($lain !== $c) {
                    $fp += $cm[$lain][$c];
                    $fn += $cm[$c][$lain];
                }
            }
            $perKelas[$c] = [
                'tp' => $tp, 'fp' => $fp, 'fn' => $fn,
                'precision' => ($tp + $fp) ? $tp / ($tp + $fp) : 0.0,
                'recall'    => ($tp + $fn) ? $tp / ($tp + $fn) : 0.0,
                'catatan'   => ($tp + $fp) === 0 ? 'Kelas ini tidak pernah diprediksi; precision dianggap 0' : null,
            ];
        }
        return [
            'per_kelas'       => $perKelas,
            'precision_macro' => array_sum(array_column($perKelas, 'precision')) / 3,
            'recall_macro'    => array_sum(array_column($perKelas, 'recall')) / 3,
        ];
    }

    /** Simpangan baku sampel (pembagi n − 1). */
    public static function stdSampel(array $x): float
    {
        $n = count($x);
        if ($n < 2) {
            return 0.0;
        }
        $mean = array_sum($x) / $n;
        $ss = 0.0;
        foreach ($x as $v) {
            $ss += ($v - $mean) ** 2;
        }
        return sqrt($ss / ($n - 1));
    }
}
