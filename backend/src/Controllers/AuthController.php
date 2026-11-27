<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Auth, HttpException, Request, Response, Validator};
use Sipis\Repositories\PenggunaRepository;

final class AuthController
{
    private PenggunaRepository $repo;

    public function __construct()
    {
        $this->repo = new PenggunaRepository();
    }

    public function login(Request $req): void
    {
        $v = new Validator($req->body());
        $v->required('username', 'Username')->required('password', 'Password')->validate('Username dan password wajib diisi');

        $u = $this->repo->findForLogin((string) $req->input('username'));
        $password = (string) ($req->body()['password'] ?? '');
        if (!$u || !password_verify($password, $u['password_hash']) || (int) $u['aktif'] !== 1) {
            throw new HttpException(401, 'Username atau password salah');
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            $this->repo->setPassword((int) $u['id'], $password);
        }
        Auth::login($u);
        Response::ok(Auth::user());
    }

    public function logout(Request $req): void
    {
        Auth::logout();
        Response::ok(['keluar' => true]);
    }

    public function me(Request $req): void
    {
        Response::ok(Auth::user());
    }

    public function gantiPassword(Request $req): void
    {
        $v = new Validator($req->body());
        $v->required('password_lama', 'Password lama')->required('password_baru', 'Password baru')
          ->minLength('password_baru', 6, 'Password baru')->validate();
        $hash = $this->repo->passwordHash(Auth::id());
        if (!$hash || !password_verify((string) $req->body()['password_lama'], $hash)) {
            throw HttpException::validasi(['password_lama' => 'Password lama tidak sesuai']);
        }
        $this->repo->setPassword(Auth::id(), (string) $req->body()['password_baru']);
        Response::ok(['diubah' => true]);
    }
}
