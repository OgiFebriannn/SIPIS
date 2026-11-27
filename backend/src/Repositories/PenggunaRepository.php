<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;

final class PenggunaRepository
{
    private const KOLOM = 'id, nama, username, peran, aktif, dibuat_pada';

    public function all(): array
    {
        return array_map([self::class, 'cast'], DB::all('SELECT ' . self::KOLOM . ' FROM pengguna ORDER BY peran, nama'));
    }

    public function find(int $id): ?array
    {
        $u = DB::one('SELECT ' . self::KOLOM . ' FROM pengguna WHERE id = ?', [$id]);
        return $u ? self::cast($u) : null;
    }

    /** Termasuk password_hash — hanya untuk login. */
    public function findForLogin(string $username): ?array
    {
        return DB::one('SELECT * FROM pengguna WHERE username = ?', [$username]);
    }

    public function passwordHash(int $id): ?string
    {
        return DB::value('SELECT password_hash FROM pengguna WHERE id = ?', [$id]);
    }

    public function create(array $d): int
    {
        return DB::insert('INSERT INTO pengguna (nama, username, password_hash, peran, aktif) VALUES (?,?,?,?,?)',
            [$d['nama'], $d['username'], password_hash($d['password'], PASSWORD_DEFAULT), $d['peran'], $d['aktif'] ? 1 : 0]);
    }

    public function update(int $id, array $d): void
    {
        DB::query('UPDATE pengguna SET nama = ?, username = ?, peran = ?, aktif = ? WHERE id = ?',
            [$d['nama'], $d['username'], $d['peran'], $d['aktif'] ? 1 : 0, $id]);
        if (!empty($d['password'])) {
            $this->setPassword($id, $d['password']);
        }
    }

    public function setPassword(int $id, string $password): void
    {
        DB::query('UPDATE pengguna SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function delete(int $id): void
    {
        DB::query('DELETE FROM pengguna WHERE id = ?', [$id]);
    }

    public function jumlahAdminAktif(): int
    {
        return (int) DB::value("SELECT COUNT(*) FROM pengguna WHERE peran = 'admin' AND aktif = 1");
    }

    private static function cast(array $u): array
    {
        $u['id'] = (int) $u['id'];
        $u['aktif'] = (bool) $u['aktif'];
        return $u;
    }
}
