<?php
declare(strict_types=1);

namespace Sipis\Core;

/** Autentikasi berbasis session PHP. Pengguna dimuat ulang dari DB setiap request. */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name(config('session_name'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['user_id'] ?? null;
            if ($id) {
                $u = Database::one('SELECT id, nama, username, peran, aktif FROM pengguna WHERE id = ?', [$id]);
                if ($u && (int) $u['aktif'] === 1) {
                    unset($u['aktif']);
                    self::$user = $u;
                } else {
                    self::logout(); // akun dihapus/nonaktif: sesi dibatalkan
                }
            }
        }
        return self::$user;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function isAdmin(): bool
    {
        return (self::user()['peran'] ?? null) === 'admin';
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['peran'] = $user['peran'];
        self::$user = ['id' => (int) $user['id'], 'nama' => $user['nama'], 'username' => $user['username'], 'peran' => $user['peran']];
        self::$loaded = true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
            session_destroy();
        }
        self::$user = null;
    }
}
