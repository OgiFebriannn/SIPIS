<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;

final class RekomendasiRepository
{
    public const KATEGORI = ['sanitasi', 'kultur_teknis', 'hayati', 'kimia', 'terpadu', 'pemantauan'];

    public function list(?int $penyakitId = null, ?string $kelas = null): array
    {
        $sql = 'SELECT r.*, p.nama_penyakit FROM rekomendasi r JOIN penyakit p ON p.id = r.penyakit_id WHERE 1=1';
        $params = [];
        if ($penyakitId) {
            $sql .= ' AND r.penyakit_id = ?';
            $params[] = $penyakitId;
        }
        if ($kelas) {
            $sql .= ' AND r.kelas_prioritas = ?';
            $params[] = $kelas;
        }
        $sql .= " ORDER BY r.penyakit_id, FIELD(r.kelas_prioritas, 'Tinggi','Sedang','Rendah'), r.urutan, r.id";
        return array_map([self::class, 'cast'], DB::all($sql, $params));
    }

    public function find(int $id): ?array
    {
        $r = DB::one('SELECT r.*, p.nama_penyakit FROM rekomendasi r JOIN penyakit p ON p.id = r.penyakit_id WHERE r.id = ?', [$id]);
        return $r ? self::cast($r) : null;
    }

    public function untuk(int $penyakitId, string $kelas): array
    {
        return array_map(fn($r) => ['urutan' => (int) $r['urutan'], 'kategori' => $r['kategori'], 'tindakan' => $r['tindakan']],
            DB::all('SELECT urutan, kategori, tindakan FROM rekomendasi WHERE penyakit_id = ? AND kelas_prioritas = ? ORDER BY urutan, id',
                [$penyakitId, $kelas]));
    }

    public function nextUrutan(int $penyakitId, string $kelas): int
    {
        return (int) DB::value('SELECT COALESCE(MAX(urutan), 0) + 1 FROM rekomendasi WHERE penyakit_id = ? AND kelas_prioritas = ?',
            [$penyakitId, $kelas]);
    }

    public function create(array $d): int
    {
        return DB::insert('INSERT INTO rekomendasi (penyakit_id, kelas_prioritas, urutan, kategori, tindakan) VALUES (?,?,?,?,?)',
            [$d['penyakit_id'], $d['kelas_prioritas'], $d['urutan'], $d['kategori'], $d['tindakan']]);
    }

    public function update(int $id, array $d): void
    {
        DB::query('UPDATE rekomendasi SET penyakit_id = ?, kelas_prioritas = ?, urutan = ?, kategori = ?, tindakan = ? WHERE id = ?',
            [$d['penyakit_id'], $d['kelas_prioritas'], $d['urutan'], $d['kategori'], $d['tindakan'], $id]);
    }

    public function delete(int $id): void
    {
        DB::query('DELETE FROM rekomendasi WHERE id = ?', [$id]);
    }

    private static function cast(array $r): array
    {
        $r['id'] = (int) $r['id'];
        $r['penyakit_id'] = (int) $r['penyakit_id'];
        $r['urutan'] = (int) $r['urutan'];
        return $r;
    }
}
