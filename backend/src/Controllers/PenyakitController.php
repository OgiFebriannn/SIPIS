<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Database, HttpException, Request, Response, Validator};
use Sipis\Repositories\PenyakitRepository;

final class PenyakitController
{
    private PenyakitRepository $repo;

    public function __construct()
    {
        $this->repo = new PenyakitRepository();
    }

    public function index(Request $req): void
    {
        Response::ok($this->repo->all());
    }

    public function show(Request $req): void
    {
        Response::ok($this->ambil($req->intParam('id')));
    }

    public function store(Request $req): void
    {
        $d = $this->validasi($req);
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
        $this->ambil($id);
        $d = $this->validasi($req);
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
        $p = $this->ambil($id);
        try {
            $this->repo->delete($id);
        } catch (\PDOException $e) {
            if (Database::isFkViolation($e)) {
                throw new HttpException(409, 'Penyakit masih dipakai pada data latih atau riwayat klasifikasi sehingga tidak dapat dihapus');
            }
            throw $e;
        }
        if ($p['gambar']) {
            $file = config('upload.dir') . '/' . basename((string) parse_url($p['gambar'], PHP_URL_PATH)); // buang ?v=...
            if (is_file($file)) {
                unlink($file);
            }
        }
        Response::ok(['dihapus' => true]);
    }

    public function uploadGambar(Request $req): void
    {
        $id = $req->intParam('id');
        $p = $this->ambil($id);
        $f = $_FILES['gambar'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw HttpException::validasi(['gambar' => 'Gambar wajib dipilih']);
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw HttpException::validasi(['gambar' => 'Gambar gagal diunggah']);
        }
        if ($f['size'] > config('upload.max_bytes')) {
            throw HttpException::validasi(['gambar' => 'Ukuran gambar maksimal 2 MB']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if (!$ext) {
            throw HttpException::validasi(['gambar' => 'Format gambar harus JPG, PNG, atau WEBP']);
        }
        $dir = config('upload.dir');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        foreach (glob("$dir/$id.*") ?: [] as $lama) {
            unlink($lama);
        }
        $nama = "$id.$ext";
        if (!move_uploaded_file($f['tmp_name'], "$dir/$nama")) {
            throw new HttpException(500, 'Gambar gagal disimpan');
        }
        $this->repo->setGambar($id, config('upload.url') . "/$nama?v=" . time());
        Response::ok($this->repo->find($id));
    }

    private function ambil(int $id): array
    {
        return $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Penyakit');
    }

    private function validasi(Request $req): array
    {
        $v = new Validator($req->body());
        $v->required('nama_penyakit', 'Nama penyakit')->maxLength('nama_penyakit', 50, 'Nama penyakit')
          ->maxLength('nama_latin', 120, 'Nama latin')->validate();
        return [
            'nama_penyakit' => $v->value('nama_penyakit'),
            'nama_latin'    => (string) $v->value('nama_latin'),
            'deskripsi'     => (string) $v->value('deskripsi'),
            'gejala'        => (string) $v->value('gejala'),
        ];
    }

    private function duplikat(\PDOException $e): never
    {
        if (Database::isDuplicate($e)) {
            throw new HttpException(409, 'Nama penyakit sudah terdaftar', ['nama_penyakit' => 'Nama penyakit sudah terdaftar']);
        }
        throw $e;
    }
}
