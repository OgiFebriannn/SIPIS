<?php
declare(strict_types=1);

namespace Sipis\Core;

/**
 * Router berbasis tabel. Setiap route membawa peran minimum:
 * 'publik', 'pengguna' (semua yang login), atau 'admin'.
 * Pemeriksaan peran dilakukan di sini sebelum controller dipanggil.
 */
final class Router
{
    private array $routes = [];

    public function get(string $pattern, array $handler, string $peran): void    { $this->add('GET', $pattern, $handler, $peran); }
    public function post(string $pattern, array $handler, string $peran): void   { $this->add('POST', $pattern, $handler, $peran); }
    public function put(string $pattern, array $handler, string $peran): void    { $this->add('PUT', $pattern, $handler, $peran); }
    public function delete(string $pattern, array $handler, string $peran): void { $this->add('DELETE', $pattern, $handler, $peran); }

    private function add(string $method, string $pattern, array $handler, string $peran): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'peran');
    }

    public function dispatch(Request $req): void
    {
        $pathCocok = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $req->path, $m)) {
                continue;
            }
            $pathCocok = true;
            if ($route['method'] !== $req->method) {
                continue;
            }
            $req->params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $this->cekPeran($route['peran']);
            [$class, $method] = $route['handler'];
            (new $class())->$method($req);
            return;
        }
        if ($pathCocok) {
            throw new HttpException(405, 'Metode tidak diizinkan');
        }
        throw new HttpException(404, 'Endpoint tidak ditemukan');
    }

    private function cekPeran(string $peran): void
    {
        if ($peran === 'publik') {
            return;
        }
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401, 'Silakan login terlebih dahulu');
        }
        if ($peran === 'admin' && $user['peran'] !== 'admin') {
            throw new HttpException(403, 'Anda tidak berhak mengakses fitur ini');
        }
    }
}
