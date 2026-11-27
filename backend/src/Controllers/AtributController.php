<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Database, HttpException, Request, Response, Validator};
use Sipis\Repositories\AtributRepository;

final class AtributController
{
    private AtributRepository $repo;

    public function __construct()
    {
        $this->repo = new AtributRepository();
    }

    public function index(Request $req): void
    {
        Response::ok($this->repo->all());
    }

    public function store(Request $req): void
    {
        $v = new Validator($req->body());
        $v->required('kode', 'Kode')->pattern('kode', '/^A\d{1,2}$/', 'Kode harus berformat A1, A2, …')
          ->required('kolom', 'Kolom')->pattern('kolom', '/^[a-z_]{3,30}$/', 'Kolom hanya huruf kecil dan garis bawah')
          ->required('nama_atribut', 'Nama atribut')->integer('urutan', 'Urutan', 1);
        $kolom = $v->value('kolom');
        // Kolom harus benar-benar ada pada data_latih; atribut baru di luar itu mengubah isi penelitian.
        if ($kolom && !in_array($kolom, [...AtributRepository::KOLOM_KONDISI, 'penyakit_id'], true)) {
            $v->addError('kolom', 'Kolom harus salah satu dari: curah_hujan, luas_terdampak, jarak_tanam, fase_pertumbuhan, penyakit_id');
        }
        $v->validate();
        try {
            $id = $this->repo->create($this->data($v));
        } catch (\PDOException $e) {
            $this->duplikat($e);
        }
        Response::ok($this->repo->find($id), null, 201);
    }

    public function update(Request $req): void
    {
        $id = $req->intParam('id');
        $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Atribut');
        $v = new Validator($req->body());
        $v->required('kode', 'Kode')->pattern('kode', '/^A\d{1,2}$/', 'Kode harus berformat A1, A2, …')
          ->required('nama_atribut', 'Nama atribut')->maxLength('nama_atribut', 100, 'Nama atribut')
          ->integer('urutan', 'Urutan', 1)->validate();
        try {
            $this->repo->update($id, $this->data($v));
        } catch (\PDOException $e) {
            $this->duplikat($e);
        }
        Response::ok($this->repo->find($id));
    }

    public function destroy(Request $req): void
    {
        $id = $req->intParam('id');
        $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Atribut');
        $this->repo->delete($id);
        Response::ok(['dihapus' => true]);
    }

    public function storeNilai(Request $req): void
    {
        $atributId = $req->intParam('id');
        $a = $this->repo->find($atributId) ?? throw HttpException::tidakDitemukan('Atribut');
        if ($a['kolom'] === 'penyakit_id') {
            throw new HttpException(422, 'Nilai atribut Penyakit diambil dari Data Penyakit');
        }
        $d = $this->validasiNilai($req);
        try {
            $id = $this->repo->createNilai($atributId, $d);
        } catch (\PDOException $e) {
            $this->duplikat($e, 'nilai');
        }
        Response::ok($this->repo->findNilai($id), null, 201);
    }

    public function updateNilai(Request $req): void
    {
        $id = $req->intParam('id');
        $this->repo->findNilai($id) ?? throw HttpException::tidakDitemukan('Nilai atribut');
        try {
            $this->repo->updateNilai($id, $this->validasiNilai($req));
        } catch (\PDOException $e) {
            $this->duplikat($e, 'nilai');
        }
        Response::ok($this->repo->findNilai($id));
    }

    public function destroyNilai(Request $req): void
    {
        $id = $req->intParam('id');
        $this->repo->findNilai($id) ?? throw HttpException::tidakDitemukan('Nilai atribut');
        $this->repo->deleteNilai($id);
        Response::ok(['dihapus' => true]);
    }

    private function data(Validator $v): array
    {
        return [
            'kode'         => strtoupper((string) $v->value('kode')),
            'kolom'        => $v->value('kolom'),
            'nama_atribut' => $v->value('nama_atribut'),
            'satuan'       => (string) $v->value('satuan'),
            'petunjuk'     => (string) $v->value('petunjuk'),
            'urutan'       => (int) ($v->value('urutan') ?: 1),
        ];
    }

    private function validasiNilai(Request $req): array
    {
        $v = new Validator($req->body());
        $v->required('nilai', 'Nilai')->maxLength('nilai', 30, 'Nilai')
          ->numeric('batas_bawah', 'Batas bawah')->numeric('batas_atas', 'Batas atas')->integer('urutan', 'Urutan', 1);
        $bb = $v->value('batas_bawah');
        $ba = $v->value('batas_atas');
        if (is_numeric($bb) && is_numeric($ba) && (float) $bb >= (float) $ba) {
            $v->addError('batas_atas', 'Batas atas harus lebih besar dari batas bawah');
        }
        $v->validate();
        return [
            'nilai'       => $v->value('nilai'),
            'batas_bawah' => is_numeric($bb) ? (float) $bb : null,
            'batas_atas'  => is_numeric($ba) ? (float) $ba : null,
            'keterangan'  => (string) $v->value('keterangan'),
            'urutan'      => (int) ($v->value('urutan') ?: 1),
        ];
    }

    private function duplikat(\PDOException $e, string $field = 'kode'): never
    {
        if (Database::isDuplicate($e)) {
            throw new HttpException(409, 'Data sudah terdaftar', [$field => ucfirst($field) . ' sudah terdaftar']);
        }
        throw $e;
    }
}
