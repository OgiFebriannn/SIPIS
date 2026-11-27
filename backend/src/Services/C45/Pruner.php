<?php
declare(strict_types=1);

namespace Sipis\Services\C45;

/**
 * Pessimistic error pruning C4.5 dengan confidence factor (CF) 25% (subbab 2.3.5 e).
 * Bottom-up: subpohon diganti satu daun bila estimasi galat daun ≤ estimasi galat subpohon.
 */
final class Pruner
{
    private const EPS = 1e-9;

    private array $catatan = [];
    private array $dipangkas = [];

    public function __construct(
        private float $cf = 0.25,
        private float $z = 0.69,
        private array $namaAtribut = [],
    ) {
    }

    /**
     * Galat tambahan U(N, E) — fungsi addErrs C4.5 (Quinlan, 1993).
     * E = 0 → persamaan (2.6); E ≥ 1 → persamaan (2.5).
     */
    public static function addErrs(float $N, float $E, float $CF = 0.25, float $z = 0.69): float
    {
        if ($N <= 0) {
            return 0.0;
        }
        $coeff = $z * $z;
        if ($E < 1e-6) {
            return $N * (1 - pow($CF, 1 / $N));
        }
        if ($E < 0.9999) {
            $v0 = $N * (1 - pow($CF, 1 / $N));
            return $v0 + $E * (self::addErrs($N, 1, $CF, $z) - $v0);
        }
        if ($E + 0.5 >= $N) {
            return 0.67 * ($N - $E);
        }
        $pr = ($E + 0.5 + $coeff / 2
                + sqrt($coeff * (($E + 0.5) * (1 - ($E + 0.5) / $N) + $coeff / 4)))
            / ($N + $coeff);
        return $N * $pr - $E;
    }

    /** @return array{pohon: array, catatan: array, dipangkas: string[]} */
    public function prune(array $pohon): array
    {
        $this->catatan = [];
        $this->dipangkas = [];
        [$hasil] = $this->proses($pohon, []);
        return ['pohon' => $hasil, 'catatan' => $this->catatan, 'dipangkas' => $this->dipangkas];
    }

    /** @return array{0: array, 1: float} [simpul hasil, estimasi galat] */
    private function proses(array $node, array $jalur): array
    {
        if ($node['tipe'] === 'daun') {
            return [$node, $node['salah'] + self::addErrs($node['n'], $node['salah'], $this->cf, $this->z)];
        }

        $cabangBaru = [];
        $subtotal = 0.0;
        $rincianDaun = [];
        foreach ($node['cabang'] as $c) {
            $jalurAnak = [...$jalur, ['kode' => $node['atribut'], 'nilai' => $c['nilai']]];
            [$anak, $est] = $this->proses($c['anak'], $jalurAnak);
            $cabangBaru[] = ['nilai' => $c['nilai'], 'anak' => $anak];
            $subtotal += $est;
            if ($anak['tipe'] === 'daun') {
                $u = self::addErrs($anak['n'], $anak['salah'], $this->cf, $this->z);
                $rincianDaun[] = [
                    'simpul' => $node['atribut'] . ' = ' . $c['nilai'],
                    'kelas'  => $anak['kelas'],
                    'N' => $anak['n'], 'E' => $anak['salah'], 'U' => $u, 'total' => $anak['salah'] + $u,
                ];
            }
        }

        $n = $node['n'];
        $kelas = $node['kelas_mayoritas'];
        $e = $n - ($node['distribusi'][$kelas] ?? 0);
        $u = self::addErrs($n, $e, $this->cf, $this->z);
        $galatDaun = $e + $u;
        $pangkas = $galatDaun <= $subtotal + self::EPS;

        $this->catatan[] = [
            'simpul'    => $node['id'],
            'atribut'   => $node['atribut'],
            'jalur'     => $jalur ? implode(' DAN ', array_map(fn($j) => "{$j['kode']} = {$j['nilai']}", $jalur)) : '(akar)',
            'daun'      => $rincianDaun,
            'subpohon'  => $subtotal,
            'ganti_daun' => ['kelas' => $kelas, 'N' => $n, 'E' => $e, 'U' => $u, 'total' => $galatDaun],
            'dipangkas' => $pangkas,
        ];

        if ($pangkas) {
            $this->dipangkas[] = $node['id'];
            return [[
                'id'         => $node['id'],
                'tipe'       => 'daun',
                'kelas'      => $kelas,
                'n'          => $n,
                'salah'      => $e,
                'distribusi' => $node['distribusi'],
                'hasil_pangkas' => $node['atribut'],
            ], $galatDaun];
        }

        $node['cabang'] = $cabangBaru;
        return [$node, $subtotal];
    }

    /** Tandai simpul pada pohon penuh yang dipangkas (untuk garis putus-putus di UI). */
    public static function tandai(array $node, array $ids): array
    {
        if ($node['tipe'] === 'simpul') {
            $node['dipangkas'] = in_array($node['id'], $ids, true);
            foreach ($node['cabang'] as $i => $c) {
                $node['cabang'][$i]['anak'] = self::tandai($c['anak'], $ids);
            }
        }
        return $node;
    }
}
