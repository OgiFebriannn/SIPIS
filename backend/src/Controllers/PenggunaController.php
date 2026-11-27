<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Auth, Database, HttpException, Request, Response, Validator};
use Sipis\Repositories\PenggunaRepository;

final class PenggunaController
{
    private PenggunaRepository $repo;

    public function __construct()
    {
        $this->repo = new PenggunaRepository();
    }

    public function index(Request $req): void
    {
        Response::ok($this->repo->all());
    }

    public function store(Request $req): void
    {
        $d = $this->validasi($req, true);
        try {
            $id = $this->repo->create($d);
        } catch (\PDOException $e) {
            $this->duplikat($e);
        }
        Response::ok($this->repo->find($id), null, 201);
    }

    public function update(Request $req): void
    {
        $id = $req->intParam('id');
        $lama = $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Pengguna');
        $d = $this->validasi($req, false);
        if ($id === Auth::id() && ($d['peran'] !== 'admin' || !$d['aktif'])) {
            throw new HttpException(422, 'Anda tidak dapat menurunkan peran atau menonaktifkan akun sendiri');
        }
        if ($lama['peran'] === 'admin' && $lama['aktif'] && ($d['peran'] !== 'admin' || !$d['aktif']) && $this->repo->jumlahAdminAktif() <= 1) {
            throw new HttpException(422, 'Minimal harus ada satu admin aktif');
        }
        try {
            $this->repo->update($id, $d);
        } catch (\PDOException $e) {
            $this->duplikat($e);
        }
        Response::ok($this->repo->find($id));
    }

    public function destroy(Request $req): void
    {
        $id = $req->intParam('id');
        $u = $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Pengguna');
        if ($id === Auth::id()) {
            throw new HttpException(422, 'Anda tidak dapat menghapus akun sendiri');
        }
        if ($u['peran'] === 'admin' && $u['aktif'] && $this->repo->jumlahAdminAktif() <= 1) {
            throw new HttpException(422, 'Minimal harus ada satu admin aktif');
        }
        $this->repo->delete($id);
        Response::ok(['dihapus' => true]);
    }

    private function validasi(Request $req, bool $baru): array
    {
        $v = new Validator($req->body());
        $v->required('nama', 'Nama')->maxLength('nama', 100, 'Nama')
          ->required('username', 'Username')->pattern('username', '/^[a-zA-Z0-9_.]{3,50}$/', 'Username 3–50 karakter: huruf, angka, titik, atau garis bawah')
          ->required('peran', 'Peran')->in('peran', ['admin', 'pengguna'], 'Peran')
          ->minLength('password', 6, 'Password');
        if ($baru) {
            $v->required('password', 'Password');
        }
        $v->validate();
        $aktif = $req->body()['aktif'] ?? true;
        return [
            'nama'     => $v->value('nama'),
            'username' => $v->value('username'),
            'peran'    => $v->value('peran'),
            'password' => (string) ($req->body()['password'] ?? ''),
            'aktif'    => filter_var($aktif, FILTER_VALIDATE_BOOL),
        ];
    }

    private function duplikat(\PDOException $e): never
    {
        if (Database::isDuplicate($e)) {
            throw new HttpException(409, 'Username sudah dipakai', ['username' => 'Username sudah dipakai']);
        }
        throw $e;
    }
}
