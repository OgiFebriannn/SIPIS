<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;
use Sipis\Core\Validator;

/**
 * Atribut & nilai atribut. Juga menyediakan "domain" (semua nilai yang mungkin)
 * untuk C4.5 dan validasi input kondisi kebun.
 */
final class AtributRepository
{
    /** Kolom kondisi kebun (A1–A4) pada data_latih / riwayat. */
    public const KOLOM_KONDISI = ['curah_hujan', 'luas_terdampak', 'jarak_tanam', 'fase_pertumbuhan'];

    public function all(): array
    {
        $atribut = DB::all('SELECT * FROM atribut ORDER BY urutan, id');
        $nilai = DB::all('SELECT * FROM nilai_atribut ORDER BY urutan, id');
        $penyakit = DB::all('SELECT id, nama_penyakit FROM penyakit ORDER BY id');
        foreach ($atribut as &$a) {
            $a['id'] = (int) $a['id'];
            if ($a['kolom'] === 'penyakit_id') {
                $a['sumber_nilai'] = 'penyakit';
                $a['nilai'] = array_map(fn($p, $i) => [
                    'id' => null, 'nilai' => $p['nama_penyakit'], 'penyakit_id' => (int) $p['id'],
                    'batas_bawah' => null, 'batas_atas' => null, 'keterangan' => null, 'urutan' => $i + 1,
                ], $penyakit, array_keys($penyakit));
            } else {
                $a['sumber_nilai'] = 'nilai_atribut';
                $a['nilai'] = array_values(array_map(fn($n) => self::castNilai($n),
                    array_filter($nilai, fn($n) => (int) $n['atribut_id'] === $a['id'])));
            }
        }
        return $atribut;
    }

    public function find(int $id): ?array
    {
        return DB::one('SELECT * FROM atribut WHERE id = ?', [$id]);
    }

    public function create(array $d): int
    {
        return DB::insert('INSERT INTO atribut (kode, kolom, nama_atribut, satuan, petunjuk, urutan) VALUES (?,?,?,?,?,?)',
            [$d['kode'], $d['kolom'], $d['nama_atribut'], $d['satuan'] ?: null, $d['petunjuk'] ?: null, $d['urutan']]);
    }

    public function update(int $id, array $d): void
    {
        DB::query('UPDATE atribut SET kode = ?, nama_atribut = ?, satuan = ?, petunjuk = ?, urutan = ? WHERE id = ?',
            [$d['kode'], $d['nama_atribut'], $d['satuan'] ?: null, $d['petunjuk'] ?: null, $d['urutan'], $id]);
    }

    public function delete(int $id): void
    {
        DB::query('DELETE FROM atribut WHERE id = ?', [$id]);
    }

    public function findNilai(int $id): ?array
    {
        $n = DB::one('SELECT * FROM nilai_atribut WHERE id = ?', [$id]);
        return $n ? self::castNilai($n) : null;
    }

    public function createNilai(int $atributId, array $d): int
    {
        return DB::insert('INSERT INTO nilai_atribut (atribut_id, nilai, batas_bawah, batas_atas, keterangan, urutan) VALUES (?,?,?,?,?,?)',
            [$atributId, $d['nilai'], $d['batas_bawah'], $d['batas_atas'], $d['keterangan'] ?: null, $d['urutan']]);
    }

    public function updateNilai(int $id, array $d): void
    {
        DB::query('UPDATE nilai_atribut SET nilai = ?, batas_bawah = ?, batas_atas = ?, keterangan = ?, urutan = ? WHERE id = ?',
            [$d['nilai'], $d['batas_bawah'], $d['batas_atas'], $d['keterangan'] ?: null, $d['urutan'], $id]);
    }

    public function deleteNilai(int $id): void
    {
        DB::query('DELETE FROM nilai_atribut WHERE id = ?', [$id]);
    }

    /** Peta kolom → info atribut kondisi: ['curah_hujan' => ['kode'=>'A1','nama'=>..., 'nilai'=>[...]]]. */
    public function kondisi(): array
    {
        $hasil = [];
        foreach ($this->all() as $a) {
            $hasil[$a['kolom']] = ['kode' => $a['kode'], 'nama' => $a['nama_atribut'], 'nilai' => array_column($a['nilai'], 'nilai')];
        }
        return $hasil;
    }

    /** Domain untuk C4.5: ['A1' => [...], ..., 'A5' => [nama penyakit...]]. */
    public function domain(): array
    {
        $d = [];
        foreach ($this->kondisi() as $info) {
            $d[$info['kode']] = $info['nilai'];
        }
        ksort($d);
        return $d;
    }

    /** ['A1' => 'Curah hujan dalam satu minggu', ...] */
    public function namaAtribut(): array
    {
        $n = [];
        foreach ($this->kondisi() as $info) {
            $n[$info['kode']] = $info['nama'];
        }
        ksort($n);
        return $n;
    }

    /** ['curah_hujan' => 'A1', ..., 'penyakit_id' => 'A5'] */
    public function kodePerKolom(): array
    {
        return array_column(DB::all('SELECT kolom, kode FROM atribut'), 'kode', 'kolom');
    }

    /**
     * Validasi penyakit_id + empat kondisi kebun terhadap nilai terdaftar di DB.
     * Menambahkan error ke $v; mengembalikan peta kolom → label.
     */
    public function validasiKondisi(Validator $v): void
    {
        $kondisi = $this->kondisi();
        $v->required('penyakit_id', 'Penyakit');
        $pid = $v->value('penyakit_id');
        if ($pid !== null && $pid !== '' &&
            (filter_var($pid, FILTER_VALIDATE_INT) === false || !DB::value('SELECT 1 FROM penyakit WHERE id = ?', [(int) $pid]))) {
            $v->addError('penyakit_id', 'Penyakit tidak terdaftar');
        }
        foreach (self::KOLOM_KONDISI as $kolom) {
            $info = $kondisi[$kolom] ?? ['nama' => $kolom, 'nilai' => []];
            $v->required($kolom, $info['nama'])->in($kolom, $info['nilai'], $info['nama']);
        }
    }

    private static function castNilai(array $n): array
    {
        return [
            'id'          => (int) $n['id'],
            'atribut_id'  => (int) $n['atribut_id'],
            'nilai'       => $n['nilai'],
            'batas_bawah' => $n['batas_bawah'] !== null ? (float) $n['batas_bawah'] : null,
            'batas_atas'  => $n['batas_atas'] !== null ? (float) $n['batas_atas'] : null,
            'keterangan'  => $n['keterangan'],
            'urutan'      => (int) $n['urutan'],
        ];
    }
}
