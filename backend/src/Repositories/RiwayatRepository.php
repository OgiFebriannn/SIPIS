<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;

final class RiwayatRepository
{
    private const SELECT = 'SELECT r.*, p.nama_penyakit, p.gambar, u.nama AS nama_pengguna, a.no_aturan
        FROM riwayat_klasifikasi r
        JOIN penyakit p ON p.id = r.penyakit_id
        JOIN pengguna u ON u.id = r.pengguna_id
        LEFT JOIN aturan_pohon a ON a.id = r.aturan_id';

    public function create(array $d): int
    {
        return DB::insert('INSERT INTO riwayat_klasifikasi (pengguna_id, penyakit_id, model_id, aturan_id, curah_hujan, luas_terdampak,
                           jarak_tanam, fase_pertumbuhan, kelas_hasil, aturan_teks) VALUES (?,?,?,?,?,?,?,?,?,?)', [
            $d['pengguna_id'], $d['penyakit_id'], $d['model_id'], $d['aturan_id'], $d['curah_hujan'], $d['luas_terdampak'],
            $d['jarak_tanam'], $d['fase_pertumbuhan'], $d['kelas_hasil'], $d['aturan_teks'],
        ]);
    }

    /** @return array{0: array, 1: int} */
    public function list(array $f, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($f);
        $total = (int) DB::value("SELECT COUNT(*) FROM riwayat_klasifikasi r $where", $params);
        $rows = DB::all(self::SELECT . " $where ORDER BY r.waktu DESC, r.id DESC LIMIT $limit OFFSET $offset", $params);
        return [array_map([self::class, 'cast'], $rows), $total];
    }

    public function semua(array $f): array
    {
        [$where, $params] = $this->filter($f);
        return array_map([self::class, 'cast'], DB::all(self::SELECT . " $where ORDER BY r.waktu, r.id", $params));
    }

    public function find(int $id): ?array
    {
        $r = DB::one(self::SELECT . ' WHERE r.id = ?', [$id]);
        return $r ? self::cast($r) : null;
    }

    public function count(?int $penggunaId = null): int
    {
        return $penggunaId
            ? (int) DB::value('SELECT COUNT(*) FROM riwayat_klasifikasi WHERE pengguna_id = ?', [$penggunaId])
            : (int) DB::value('SELECT COUNT(*) FROM riwayat_klasifikasi');
    }

    public function perKelas(?int $penggunaId = null): array
    {
        $hasil = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0];
        $rows = $penggunaId
            ? DB::all('SELECT kelas_hasil k, COUNT(*) n FROM riwayat_klasifikasi WHERE pengguna_id = ? GROUP BY kelas_hasil', [$penggunaId])
            : DB::all('SELECT kelas_hasil k, COUNT(*) n FROM riwayat_klasifikasi GROUP BY kelas_hasil');
        foreach ($rows as $r) {
            $hasil[$r['k']] = (int) $r['n'];
        }
        return $hasil;
    }

    private function filter(array $f): array
    {
        $w = [];
        $p = [];
        $map = ['pengguna_id' => 'r.pengguna_id = ?', 'penyakit_id' => 'r.penyakit_id = ?', 'kelas' => 'r.kelas_hasil = ?'];
        foreach ($map as $k => $sql) {
            if (!empty($f[$k])) {
                $w[] = $sql;
                $p[] = $f[$k];
            }
        }
        if (!empty($f['dari'])) {
            $w[] = 'r.waktu >= ?';
            $p[] = $f['dari'] . ' 00:00:00';
        }
        if (!empty($f['sampai'])) {
            $w[] = 'r.waktu <= ?';
            $p[] = $f['sampai'] . ' 23:59:59';
        }
        return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $p];
    }

    private static function cast(array $r): array
    {
        foreach (['id', 'pengguna_id', 'penyakit_id'] as $k) {
            $r[$k] = (int) $r[$k];
        }
        $r['model_id'] = $r['model_id'] !== null ? (int) $r['model_id'] : null;
        $r['aturan_id'] = $r['aturan_id'] !== null ? (int) $r['aturan_id'] : null;
        return $r;
    }
}
