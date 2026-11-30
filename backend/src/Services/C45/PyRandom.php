<?php
declare(strict_types=1);

namespace Sipis\Services\C45;

/**
 * Pengacak Mersenne Twister (MT19937) yang menghasilkan urutan sama dengan modul `random` Python
 * (random.seed(int) dan random.shuffle). Dipakai agar pembagian lipatan cross validation di sistem
 * identik dengan skrip perhitungan penelitian (07_Script_dan_Gambar/revisi_c45/run.py).
 */
final class PyRandom
{
    private const N = 624;
    private const M = 397;
    private const MASK = 0xffffffff;

    /** @var int[] */
    private array $mt = [];
    private int $mti = self::N + 1;

    public function __construct(int $seed)
    {
        // random.seed(n) pada Python: kunci = potongan 32 bit dari |n|
        $n = abs($seed);
        $key = [];
        do {
            $key[] = $n & self::MASK;
            $n >>= 32;
        } while ($n > 0);
        $this->initByArray($key);
    }

    private function initGenrand(int $s): void
    {
        $this->mt[0] = $s & self::MASK;
        for ($i = 1; $i < self::N; $i++) {
            $prev = $this->mt[$i - 1];
            $this->mt[$i] = (1812433253 * ($prev ^ ($prev >> 30)) + $i) & self::MASK;
        }
        $this->mti = self::N;
    }

    /** @param int[] $key */
    private function initByArray(array $key): void
    {
        $this->initGenrand(19650218);
        $i = 1;
        $j = 0;
        $len = count($key);
        for ($k = max(self::N, $len); $k > 0; $k--) {
            $prev = $this->mt[$i - 1];
            $this->mt[$i] = (($this->mt[$i] ^ ((($prev ^ ($prev >> 30)) * 1664525) & self::MASK)) + $key[$j] + $j) & self::MASK;
            $i++;
            $j++;
            if ($i >= self::N) {
                $this->mt[0] = $this->mt[self::N - 1];
                $i = 1;
            }
            if ($j >= $len) {
                $j = 0;
            }
        }
        for ($k = self::N - 1; $k > 0; $k--) {
            $prev = $this->mt[$i - 1];
            $this->mt[$i] = (($this->mt[$i] ^ ((($prev ^ ($prev >> 30)) * 1566083941) & self::MASK)) - $i) & self::MASK;
            $i++;
            if ($i >= self::N) {
                $this->mt[0] = $this->mt[self::N - 1];
                $i = 1;
            }
        }
        $this->mt[0] = 0x80000000;
    }

    private function genrandUint32(): int
    {
        if ($this->mti >= self::N) {
            for ($kk = 0; $kk < self::N; $kk++) {
                $y = ($this->mt[$kk] & 0x80000000) | ($this->mt[($kk + 1) % self::N] & 0x7fffffff);
                $this->mt[$kk] = $this->mt[($kk + self::M) % self::N] ^ ($y >> 1) ^ (($y & 1) ? 0x9908b0df : 0);
            }
            $this->mti = 0;
        }
        $y = $this->mt[$this->mti++];
        $y ^= ($y >> 11);
        $y ^= ($y << 7) & 0x9d2c5680;
        $y ^= ($y << 15) & 0xefc60000;
        $y ^= ($y >> 18);
        return $y & self::MASK;
    }

    /** random.getrandbits(k) untuk 1 ≤ k ≤ 32. */
    private function getrandbits(int $k): int
    {
        return $this->genrandUint32() >> (32 - $k);
    }

    /** random._randbelow(n): bilangan bulat acak 0 ≤ r < n. */
    public function randbelow(int $n): int
    {
        $k = strlen(decbin($n));
        $r = $this->getrandbits($k);
        while ($r >= $n) {
            $r = $this->getrandbits($k);
        }
        return $r;
    }

    /** random.shuffle(x) pada Python. */
    public function shuffle(array $x): array
    {
        $x = array_values($x);
        for ($i = count($x) - 1; $i > 0; $i--) {
            $j = $this->randbelow($i + 1);
            [$x[$i], $x[$j]] = [$x[$j], $x[$i]];
        }
        return $x;
    }
}
