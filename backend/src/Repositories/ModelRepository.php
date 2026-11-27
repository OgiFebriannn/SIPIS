<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;

final class ModelRepository
{
    public function create(array $m, array $aturan): int
    {
        $id = DB::insert('INSERT INTO model (jenis, aktif, jumlah_data, jumlah_simpul, jumlah_daun, akurasi_latih, pohon_json, perhitungan_json, dibuat_oleh)
                          VALUES (?,?,?,?,?,?,?,?,?)', [
            $m['jenis'], 0, $m['jumlah_data'], $m['jumlah_simpul'], $m['jumlah_daun'], $m['akurasi_latih'],
            self::json($m['pohon']), self::json($m['perhitungan']), $m['dibuat_oleh'] ?: null,
        ]);
        $stmt = DB::pdo()->prepare('INSERT INTO aturan_pohon (model_id, no_aturan, kondisi_json, kondisi_teks, kelas_prioritas, jumlah_data, jumlah_salah)
                                    VALUES (?,?,?,?,?,?,?)');
        foreach ($aturan as $a) {
            $stmt->execute([$id, $a['no'], self::json($a['kondisi']), $a['kondisi_teks'], $a['kelas'], $a['jumlah_data'], $a['jumlah_salah']]);
        }
        return $id;
    }

    public function setAktif(int $id): void
    {
        DB::query('UPDATE model SET aktif = (id = ?)', [$id]);
    }

    public function find(int $id, bool $lengkap = true): ?array
    {
        $kolom = $lengkap ? '*' : 'id, jenis, aktif, jumlah_data, jumlah_simpul, jumlah_daun, akurasi_latih, dibuat_pada';
        $m = DB::one("SELECT $kolom FROM model WHERE id = ?", [$id]);
        return $m ? self::cast($m) : null;
    }

    public function aktif(bool $lengkap = true): ?array
    {
        $id = DB::value('SELECT id FROM model WHERE aktif = 1 ORDER BY id DESC LIMIT 1');
        return $id ? $this->find((int) $id, $lengkap) : null;
    }

    public function aturan(int $modelId, ?string $kelas = null): array
    {
        $sql = 'SELECT * FROM aturan_pohon WHERE model_id = ?';
        $params = [$modelId];
        if ($kelas) {
            $sql .= ' AND kelas_prioritas = ?';
            $params[] = $kelas;
        }
        $sql .= ' ORDER BY id';
        return array_map(fn($a) => [
            'id'              => (int) $a['id'],
            'no_aturan'       => $a['no_aturan'],
            'kondisi'         => json_decode($a['kondisi_json'], true),
            'kondisi_teks'    => $a['kondisi_teks'],
            'kelas_prioritas' => $a['kelas_prioritas'],
            'jumlah_data'     => (int) $a['jumlah_data'],
            'jumlah_salah'    => (int) $a['jumlah_salah'],
        ], DB::all($sql, $params));
    }

    /** Hapus model tak aktif yang tidak dirujuk riwayat maupun evaluasi (menjaga tabel tetap kecil). */
    public function bersihkan(array $simpan = []): void
    {
        $simpan = array_map('intval', $simpan) ?: [0];
        $tanda = implode(',', array_fill(0, count($simpan), '?'));
        DB::query("DELETE FROM model WHERE aktif = 0 AND id NOT IN ($tanda)
                   AND id NOT IN (SELECT model_id FROM riwayat_klasifikasi WHERE model_id IS NOT NULL)
                   AND id NOT IN (SELECT model_penuh_id FROM evaluasi WHERE model_penuh_id IS NOT NULL)
                   AND id NOT IN (SELECT model_pruning_id FROM evaluasi WHERE model_pruning_id IS NOT NULL)", $simpan);
    }

    private static function cast(array $m): array
    {
        foreach (['id', 'jumlah_data', 'jumlah_simpul', 'jumlah_daun'] as $k) {
            $m[$k] = (int) $m[$k];
        }
        $m['aktif'] = (bool) $m['aktif'];
        $m['akurasi_latih'] = $m['akurasi_latih'] !== null ? (float) $m['akurasi_latih'] : null;
        if (isset($m['pohon_json'])) {
            $m['pohon'] = json_decode($m['pohon_json'], true);
            $m['perhitungan'] = $m['perhitungan_json'] ? json_decode($m['perhitungan_json'], true) : null;
            unset($m['pohon_json'], $m['perhitungan_json']);
        }
        return $m;
    }

    public static function json(mixed $v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }
}
