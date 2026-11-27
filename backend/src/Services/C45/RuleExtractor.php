<?php
declare(strict_types=1);

namespace Sipis\Services\C45;

/** Setiap jalur akar → daun menjadi satu aturan IF–THEN (Tabel 2.10). */
final class RuleExtractor
{
    public static function extract(array $pohon): array
    {
        $aturan = [];
        self::jelajah($pohon, [], $aturan);
        foreach ($aturan as $i => &$a) {
            $a['no'] = 'R' . ($i + 1);
        }
        return $aturan;
    }

    public static function teks(array $kondisi): string
    {
        if (!$kondisi) {
            return 'JIKA (semua kondisi)';
        }
        return 'JIKA ' . implode(' DAN ', array_map(fn($k) => "{$k['kode']} = {$k['nilai']}", $kondisi));
    }

    private static function jelajah(array $node, array $kondisi, array &$aturan): void
    {
        if ($node['tipe'] === 'daun') {
            $aturan[] = [
                'kondisi'      => $kondisi,
                'kondisi_teks' => self::teks($kondisi),
                'kelas'        => $node['kelas'],
                'jumlah_data'  => $node['n'],
                'jumlah_salah' => $node['salah'],
                'daun_id'      => $node['id'],
            ];
            return;
        }
        foreach ($node['cabang'] as $c) {
            self::jelajah($c['anak'], [...$kondisi, ['kode' => $node['atribut'], 'nilai' => $c['nilai']]], $aturan);
        }
    }
}
