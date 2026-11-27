<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;

final class PenyakitRepository
{
    public function all(): array
    {
        return array_map([self::class, 'cast'], DB::all(
            'SELECT p.*, (SELECT COUNT(*) FROM data_latih d WHERE d.penyakit_id = p.id) AS jumlah_data_latih
             FROM penyakit p ORDER BY p.id'));
    }

    public function find(int $id): ?array
    {
        $p = DB::one('SELECT p.*, (SELECT COUNT(*) FROM data_latih d WHERE d.penyakit_id = p.id) AS jumlah_data_latih
                      FROM penyakit p WHERE p.id = ?', [$id]);
        return $p ? self::cast($p) : null;
    }

    public function namaById(): array
    {
        return array_column(DB::all('SELECT id, nama_penyakit FROM penyakit'), 'nama_penyakit', 'id');
    }

    public function create(array $d): int
    {
        return DB::insert('INSERT INTO penyakit (nama_penyakit, nama_latin, deskripsi, gejala) VALUES (?,?,?,?)',
            [$d['nama_penyakit'], $d['nama_latin'] ?: null, $d['deskripsi'] ?: null, $d['gejala'] ?: null]);
    }

    public function update(int $id, array $d): void
    {
        DB::query('UPDATE penyakit SET nama_penyakit = ?, nama_latin = ?, deskripsi = ?, gejala = ? WHERE id = ?',
            [$d['nama_penyakit'], $d['nama_latin'] ?: null, $d['deskripsi'] ?: null, $d['gejala'] ?: null, $id]);
    }

    public function setGambar(int $id, ?string $path): void
    {
        DB::query('UPDATE penyakit SET gambar = ? WHERE id = ?', [$path, $id]);
    }

    public function delete(int $id): void
    {
        DB::query('DELETE FROM penyakit WHERE id = ?', [$id]);
    }

    private static function cast(array $p): array
    {
        $p['id'] = (int) $p['id'];
        $p['jumlah_data_latih'] = (int) ($p['jumlah_data_latih'] ?? 0);
        return $p;
    }
}
