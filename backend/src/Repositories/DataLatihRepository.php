<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;

final class DataLatihRepository
{
    private const SELECT = 'SELECT d.*, p.nama_penyakit FROM data_latih d JOIN penyakit p ON p.id = d.penyakit_id';

    /** @return array{0: array, 1: int} [baris, total] */
    public function list(array $f, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($f);
        $total = (int) DB::value("SELECT COUNT(*) FROM data_latih d JOIN penyakit p ON p.id = d.penyakit_id $where", $params);
        $rows = DB::all(self::SELECT . " $where ORDER BY d.id LIMIT $limit OFFSET $offset", $params);
        return [array_map([self::class, 'cast'], $rows), $total];
    }

    private function filter(array $f): array
    {
        $w = [];
        $p = [];
        if (!empty($f['kelas'])) {
            $w[] = 'd.kelas_prioritas = ?';
            $p[] = $f['kelas'];
        }
        if (!empty($f['penyakit_id'])) {
            $w[] = 'd.penyakit_id = ?';
            $p[] = (int) $f['penyakit_id'];
        }
        if (!empty($f['fold'])) {
            $w[] = 'd.fold = ?';
            $p[] = (int) $f['fold'];
        }
        if (!empty($f['q'])) {
            $w[] = '(p.nama_penyakit LIKE ? OR d.curah_hujan LIKE ? OR d.luas_terdampak LIKE ? OR d.jarak_tanam LIKE ?
                     OR d.fase_pertumbuhan LIKE ? OR d.kelas_prioritas LIKE ? OR d.catatan LIKE ?)';
            array_push($p, ...array_fill(0, 7, '%' . $f['q'] . '%'));
        }
        return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $p];
    }

    public function find(int $id): ?array
    {
        $r = DB::one(self::SELECT . ' WHERE d.id = ?', [$id]);
        return $r ? self::cast($r) : null;
    }

    public function count(): int
    {
        return (int) DB::value('SELECT COUNT(*) FROM data_latih');
    }

    public function perKelas(): array
    {
        $hasil = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0];
        foreach (DB::all('SELECT kelas_prioritas, COUNT(*) n FROM data_latih GROUP BY kelas_prioritas') as $r) {
            $hasil[$r['kelas_prioritas']] = (int) $r['n'];
        }
        return $hasil;
    }

    public function create(array $d): int
    {
        return DB::insert('INSERT INTO data_latih (penyakit_id, curah_hujan, luas_terdampak, jarak_tanam, fase_pertumbuhan, kelas_prioritas, sumber, catatan)
                           VALUES (?,?,?,?,?,?,?,?)',
            [$d['penyakit_id'], $d['curah_hujan'], $d['luas_terdampak'], $d['jarak_tanam'], $d['fase_pertumbuhan'],
             $d['kelas_prioritas'], $d['sumber'] ?? 'pakar', $d['catatan'] ?: null]);
    }

    public function update(int $id, array $d): void
    {
        DB::query('UPDATE data_latih SET penyakit_id = ?, curah_hujan = ?, luas_terdampak = ?, jarak_tanam = ?, fase_pertumbuhan = ?,
                   kelas_prioritas = ?, catatan = ?, fold = NULL WHERE id = ?',
            [$d['penyakit_id'], $d['curah_hujan'], $d['luas_terdampak'], $d['jarak_tanam'], $d['fase_pertumbuhan'],
             $d['kelas_prioritas'], $d['catatan'] ?: null, $id]);
    }

    public function delete(int $id): void
    {
        DB::query('DELETE FROM data_latih WHERE id = ?', [$id]);
    }

    public function deleteAll(): void
    {
        DB::query('DELETE FROM data_latih');
    }

    /** Simpan nomor fold hasil pembagian cross validation. */
    public function setFold(array $foldPerId): void
    {
        DB::query('UPDATE data_latih SET fold = NULL');
        $stmt = DB::pdo()->prepare('UPDATE data_latih SET fold = ? WHERE id = ?');
        foreach ($foldPerId as $id => $fold) {
            $stmt->execute([$fold, $id]);
        }
    }

    /**
     * Semua data latih dalam bentuk kasus C4.5:
     * ['id'=>1,'A1'=>..,'A2'=>..,'A3'=>..,'A4'=>..,'A5'=>nama penyakit,'kelas'=>..]
     */
    public function semuaKasus(array $kodePerKolom): array
    {
        $kasus = [];
        foreach (DB::all(self::SELECT . ' ORDER BY d.id') as $r) {
            $k = ['id' => (int) $r['id']];
            foreach ($kodePerKolom as $kolom => $kode) {
                $k[$kode] = $kolom === 'penyakit_id' ? $r['nama_penyakit'] : $r[$kolom];
            }
            $k['kelas'] = $r['kelas_prioritas'];
            $kasus[] = $k;
        }
        return $kasus;
    }

    private static function cast(array $r): array
    {
        $r['id'] = (int) $r['id'];
        $r['penyakit_id'] = (int) $r['penyakit_id'];
        $r['fold'] = $r['fold'] !== null ? (int) $r['fold'] : null;
        return $r;
    }
}
