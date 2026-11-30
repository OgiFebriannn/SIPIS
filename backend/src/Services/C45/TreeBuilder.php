<?php
declare(strict_types=1);

namespace Sipis\Services\C45;

/**
 * Membangun pohon C4.5 penuh secara rekursif (subbab 2.3.5 proposal).
 *
 * Kasus: ['A1' => 'Sedang', ..., 'A5' => 'Cordana', 'kelas' => 'Tinggi'].
 * Domain: ['A1' => ['Rendah','Sedang','Tinggi'], ...] — semua nilai yang mungkin.
 */
final class TreeBuilder
{
    private const EPS = 1e-9;

    private int $counter = 0;
    private array $perhitungan = [];

    public function __construct(
        private array $domain,
        private array $namaAtribut = [],
        private int $m = 2,
    ) {
        foreach ($this->domain as &$nilai) {
            sort($nilai, SORT_STRING); // urutan cabang alfabetis
        }
        unset($nilai);
    }

    /** @return array{pohon: array, perhitungan: array} */
    public function build(array $kasus): array
    {
        $this->counter = 0;
        $this->perhitungan = [];
        $pohon = $this->simpul($kasus, array_keys($this->domain), null, []);
        return ['pohon' => $pohon, 'perhitungan' => $this->perhitungan];
    }

    private function simpul(array $S, array $kandidat, ?string $kelasInduk, array $jalur): array
    {
        $id = 'n' . $this->counter++;
        $n = count($S);
        $dist = Entropy::distribusi($S);

        if ($n === 0) {
            return $this->daun($id, $kelasInduk ?? Entropy::KELAS[0], $dist);
        }
        // Seri → urutan kanonik (Tinggi, Sedang, Rendah), sama dengan skrip penelitian (c45.py).
        // Kelas induk hanya dipakai untuk cabang tanpa data (di atas).
        $mayoritas = Entropy::mayoritas($dist);
        if (count(array_filter($dist)) === 1 || !$kandidat) {
            return $this->daun($id, $mayoritas, $dist);
        }

        $info = Entropy::entropy($dist);
        $hasil = [];
        foreach ($kandidat as $atribut) {
            $partisi = Entropy::partisi($S, $atribut);
            ksort($partisi, SORT_STRING);
            $gain = Entropy::gain($info, $n, $partisi);
            $split = Entropy::splitInfo($n, $partisi);
            $cabangCukup = count(array_filter($partisi, fn($sub) => count($sub) >= $this->m));
            $perNilai = [];
            foreach ($partisi as $nilai => $sub) {
                $d = Entropy::distribusi($sub);
                $perNilai[] = ['nilai' => (string) $nilai, 'n' => count($sub), 'distribusi' => $d, 'entropy' => Entropy::entropy($d)];
            }
            $hasil[$atribut] = [
                'kode'          => $atribut,
                'nama'          => $this->namaAtribut[$atribut] ?? $atribut,
                'gain'          => $gain,
                'split_info'    => $split,
                'gain_ratio'    => Entropy::gainRatio($gain, $split),
                'pemisahan_sah' => $cabangCukup >= 2,
                'per_nilai'     => $perNilai,
            ];
        }

        // Rata-rata gain dari SEMUA kandidat (termasuk yang pemisahannya tidak sah).
        $rataGain = array_sum(array_column($hasil, 'gain')) / count($hasil);

        $terpilih = null;
        foreach ($hasil as $atribut => $h) {
            $boleh = $h['pemisahan_sah'] && $h['gain'] > self::EPS && $h['split_info'] > 0
                && $h['gain'] >= $rataGain - self::EPS;
            if (!$boleh) {
                continue;
            }
            if ($terpilih === null || $h['gain_ratio'] > $hasil[$terpilih]['gain_ratio'] + self::EPS) {
                $terpilih = $atribut; // seri → atribut yang lebih dulu (kode terkecil) tetap
            }
        }

        $this->perhitungan[] = [
            'id'             => $id,
            'jalur'          => $jalur,
            'n'              => $n,
            'entropy'        => $info,
            'distribusi'     => $dist,
            'atribut'        => array_values($hasil),
            'rata_rata_gain' => $rataGain,
            'terpilih'       => $terpilih,
            'alasan'         => $terpilih
                ? 'Gain ratio tertinggi di antara atribut dengan pemisahan sah dan gain ≥ rata-rata gain'
                : 'Tidak ada atribut dengan pemisahan sah (setiap cabang minimal ' . $this->m . ' data) — simpul menjadi daun',
        ];

        if ($terpilih === null) {
            return $this->daun($id, $mayoritas, $dist);
        }

        $partisi = Entropy::partisi($S, $terpilih);
        $sisa = array_values(array_diff($kandidat, [$terpilih]));
        $cabang = [];
        foreach ($this->domain[$terpilih] as $nilai) {
            $cabang[] = [
                'nilai' => $nilai,
                'anak'  => $this->simpul($partisi[$nilai] ?? [], $sisa, $mayoritas,
                    [...$jalur, ['kode' => $terpilih, 'nilai' => $nilai]]),
            ];
        }

        return [
            'id'              => $id,
            'tipe'            => 'simpul',
            'atribut'         => $terpilih,
            'nama'            => $this->namaAtribut[$terpilih] ?? $terpilih,
            'n'               => $n,
            'distribusi'      => $dist,
            'kelas_mayoritas' => $mayoritas,
            'gain_ratio'      => $hasil[$terpilih]['gain_ratio'],
            'cabang'          => $cabang,
        ];
    }

    private function daun(string $id, string $kelas, array $dist): array
    {
        $n = array_sum($dist);
        return [
            'id'         => $id,
            'tipe'       => 'daun',
            'kelas'      => $kelas,
            'n'          => $n,
            'salah'      => $n - ($dist[$kelas] ?? 0),
            'distribusi' => $dist,
        ];
    }

    /** Hitung [jumlah_simpul, jumlah_daun]. */
    public static function hitung(array $node): array
    {
        if ($node['tipe'] === 'daun') {
            return [1, 1];
        }
        $simpul = 1;
        $daun = 0;
        foreach ($node['cabang'] as $c) {
            [$s, $d] = self::hitung($c['anak']);
            $simpul += $s;
            $daun += $d;
        }
        return [$simpul, $daun];
    }
}
