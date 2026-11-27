<?php
declare(strict_types=1);

namespace Sipis\Services\C45;

/** Menelusuri pohon dari akar mengikuti nilai input sampai daun. */
final class Classifier
{
    /**
     * @param array $input ['A1' => 'Tinggi', ..., 'A5' => 'Sigatoka']
     * @return array{kelas: string, jalur: array, kondisi: array, daun_id: string}
     */
    public static function classify(array $pohon, array $input): array
    {
        $node = $pohon;
        $jalur = [];
        $kondisi = [];
        while ($node['tipe'] === 'simpul') {
            $nilai = $input[$node['atribut']] ?? null;
            $berikut = null;
            foreach ($node['cabang'] as $c) {
                if ($c['nilai'] === $nilai) {
                    $berikut = $c['anak'];
                    break;
                }
            }
            if ($berikut === null) {
                // Nilai tidak dikenal pohon (mis. nilai baru ditambahkan setelah pelatihan).
                return [
                    'kelas'   => $node['kelas_mayoritas'],
                    'jalur'   => $jalur,
                    'kondisi' => $kondisi,
                    'daun_id' => $node['id'],
                    'catatan' => "Nilai '$nilai' belum dikenal model; dipakai kelas mayoritas simpul",
                ];
            }
            $jalur[] = ['kode' => $node['atribut'], 'nama' => $node['nama'], 'nilai' => $nilai];
            $kondisi[] = ['kode' => $node['atribut'], 'nilai' => $nilai];
            $node = $berikut;
        }
        return ['kelas' => $node['kelas'], 'jalur' => $jalur, 'kondisi' => $kondisi, 'daun_id' => $node['id']];
    }
}
