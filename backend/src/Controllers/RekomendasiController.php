<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Database, HttpException, Request, Response, Validator};
use Sipis\Repositories\RekomendasiRepository;
use Sipis\Services\C45\Entropy;

final class RekomendasiController
{
    private RekomendasiRepository $repo;

    public function __construct()
    {
        $this->repo = new RekomendasiRepository();
    }

    public function index(Request $req): void
    {
        $pid = (int) $req->query('penyakit_id', 0) ?: null;
        $kelas = $req->query('kelas') ?: null;
        Response::ok($this->repo->list($pid, $kelas));
    }

    public function store(Request $req): void
    {
        $d = $this->validasi($req);
        $d['urutan'] ??= $this->repo->nextUrutan($d['penyakit_id'], $d['kelas_prioritas']);
        Response::ok($this->repo->find($this->repo->create($d)), null, 201);
    }

    public function update(Request $req): void
    {
        $id = $req->intParam('id');
        $lama = $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Rekomendasi');
        $d = $this->validasi($req);
        $d['urutan'] ??= $lama['urutan'];
        $this->repo->update($id, $d);
        Response::ok($this->repo->find($id));
    }

    public function destroy(Request $req): void
    {
        $id = $req->intParam('id');
        $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Rekomendasi');
        $this->repo->delete($id);
        Response::ok(['dihapus' => true]);
    }

    private function validasi(Request $req): array
    {
        $v = new Validator($req->body());
        $v->required('penyakit_id', 'Penyakit')->integer('penyakit_id', 'Penyakit', 1)
          ->required('kelas_prioritas', 'Kelas prioritas')->in('kelas_prioritas', Entropy::KELAS, 'Kelas prioritas')
          ->required('kategori', 'Kategori')->in('kategori', RekomendasiRepository::KATEGORI, 'Kategori')
          ->required('tindakan', 'Tindakan')->integer('urutan', 'Urutan', 1);
        $pid = $v->value('penyakit_id');
        if ($pid && filter_var($pid, FILTER_VALIDATE_INT) && !Database::value('SELECT 1 FROM penyakit WHERE id = ?', [(int) $pid])) {
            $v->addError('penyakit_id', 'Penyakit tidak terdaftar');
        }
        $v->validate();
        $urutan = $v->value('urutan');
        return [
            'penyakit_id'     => (int) $pid,
            'kelas_prioritas' => $v->value('kelas_prioritas'),
            'kategori'        => $v->value('kategori'),
            'tindakan'        => $v->value('tindakan'),
            'urutan'          => ($urutan === null || $urutan === '') ? null : (int) $urutan,
        ];
    }
}
