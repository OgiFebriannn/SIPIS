<?php
declare(strict_types=1);

namespace Sipis\Services\C45;

/**
 * Fungsi murni untuk perhitungan C4.5 (persamaan 2.1–2.4 proposal).
 * Tidak ada pembulatan di sini — pembulatan hanya untuk tampilan.
 */
final class Entropy
{
    /** Urutan kanonik kelas: dipakai untuk tie-break dan urutan confusion matrix. */
    public const KELAS = ['Tinggi', 'Sedang', 'Rendah'];

    /** Hitung jumlah kasus per kelas. Kelas yang tidak muncul tetap bernilai 0. */
    public static function distribusi(array $kasus): array
    {
        $d = array_fill_keys(self::KELAS, 0);
        foreach ($kasus as $k) {
            $d[$k['kelas']] = ($d[$k['kelas']] ?? 0) + 1;
        }
        return $d;
    }

    /** Persamaan (2.1): Entropy(S) = −Σ p_i log2 p_i. */
    public static function entropy(array $distribusi): float
    {
        $n = array_sum($distribusi);
        if ($n === 0) {
            return 0.0;
        }
        $h = 0.0;
        foreach ($distribusi as $jumlah) {
            if ($jumlah > 0) {
                $p = $jumlah / $n;
                $h -= $p * log($p, 2);
            }
        }
        return $h;
    }

    /** Kelompokkan kasus berdasarkan nilai atribut. */
    public static function partisi(array $kasus, string $atribut): array
    {
        $grup = [];
        foreach ($kasus as $k) {
            $grup[$k[$atribut]][] = $k;
        }
        return $grup;
    }

    /** Persamaan (2.2): Gain(S, A). $partisi = [nilai => kasus[]]. */
    public static function gain(float $entropyS, int $n, array $partisi): float
    {
        $sisa = 0.0;
        foreach ($partisi as $sub) {
            $sisa += (count($sub) / $n) * self::entropy(self::distribusi($sub));
        }
        return $entropyS - $sisa;
    }

    /** Persamaan (2.3): SplitInfo(S, A). */
    public static function splitInfo(int $n, array $partisi): float
    {
        $s = 0.0;
        foreach ($partisi as $sub) {
            $p = count($sub) / $n;
            if ($p > 0) {
                $s -= $p * log($p, 2);
            }
        }
        return $s;
    }

    /** Persamaan (2.4): GainRatio = Gain / SplitInfo (0 bila SplitInfo = 0). */
    public static function gainRatio(float $gain, float $splitInfo): float
    {
        return $splitInfo > 0 ? $gain / $splitInfo : 0.0;
    }

    /**
     * Kelas mayoritas. Seri → kelas induk bila termasuk yang seri,
     * selain itu urutan kanonik (Tinggi lebih dulu).
     */
    public static function mayoritas(array $distribusi, ?string $kelasInduk = null): string
    {
        $max = max($distribusi);
        $seri = array_keys(array_filter($distribusi, fn($j) => $j === $max));
        if ($kelasInduk !== null && in_array($kelasInduk, $seri, true)) {
            return $kelasInduk;
        }
        foreach (self::KELAS as $kelas) {
            if (in_array($kelas, $seri, true)) {
                return $kelas;
            }
        }
        return $seri[0];
    }
}
