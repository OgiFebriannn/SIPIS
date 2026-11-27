<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Database, HttpException, Request, Response, Validator};
use Sipis\Repositories\{AtributRepository, DataLatihRepository, PenyakitRepository};
use Sipis\Services\C45\Entropy;

final class DataLatihController
{
    private DataLatihRepository $repo;
    private AtributRepository $atribut;

    public function __construct()
    {
        $this->repo = new DataLatihRepository();
        $this->atribut = new AtributRepository();
    }

    public function index(Request $req): void
    {
        [$page, $per, $offset] = $req->pagination(20, 500);
        $filter = ['q' => $req->query('q'), 'kelas' => $req->query('kelas'), 'penyakit_id' => $req->query('penyakit_id'), 'fold' => $req->query('fold')];
        [$rows, $total] = $this->repo->list($filter, $per, $offset);
        Response::ok($rows, ['page' => $page, 'per_page' => $per, 'total' => $total, 'per_kelas' => $this->repo->perKelas()]);
    }

    public function store(Request $req): void
    {
        $id = $this->repo->create($this->validasi($req));
        Response::ok($this->repo->find($id), null, 201);
    }

    public function update(Request $req): void
    {
        $id = $req->intParam('id');
        $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Data latih');
        $this->repo->update($id, $this->validasi($req));
        Response::ok($this->repo->find($id));
    }

    public function destroy(Request $req): void
    {
        $id = $req->intParam('id');
        $this->repo->find($id) ?? throw HttpException::tidakDitemukan('Data latih');
        $this->repo->delete($id);
        Response::ok(['dihapus' => true]);
    }

    /** Ganti seluruh data latih dengan 14 data ilustrasi Tabel 2.4 (terkoreksi). */
    public function muatIlustrasi(Request $req): void
    {
        if ($req->input('konfirmasi') !== true) {
            throw new HttpException(422, 'Konfirmasi diperlukan: seluruh data latih akan diganti dengan 14 data ilustrasi');
        }
        $n = self::isiIlustrasi();
        Response::ok(['jumlah' => $n]);
    }

    /** Dipakai juga oleh seed.php. */
    public static function isiIlustrasi(): int
    {
        $file = dirname(__DIR__, 2) . '/database/data-ilustrasi.json';
        $fx = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $idPenyakit = array_flip((new PenyakitRepository())->namaById());
        $repo = new DataLatihRepository();
        return Database::transaction(function () use ($fx, $idPenyakit, $repo) {
            $repo->deleteAll();
            foreach ($fx['data'] as $d) {
                if (!isset($idPenyakit[$d['A5']])) {
                    throw new HttpException(422, "Penyakit '{$d['A5']}' belum ada di Data Penyakit");
                }
                $repo->create([
                    'penyakit_id' => $idPenyakit[$d['A5']], 'curah_hujan' => $d['A1'], 'luas_terdampak' => $d['A2'],
                    'jarak_tanam' => $d['A3'], 'fase_pertumbuhan' => $d['A4'], 'kelas_prioritas' => $d['kelas'],
                    'sumber' => 'ilustrasi', 'catatan' => 'Data ilustrasi Tabel 2.4 No. ' . $d['no'],
                ]);
            }
            return count($fx['data']);
        });
    }

    private function validasi(Request $req): array
    {
        $v = new Validator($req->body());
        $this->atribut->validasiKondisi($v);
        $v->required('kelas_prioritas', 'Kelas prioritas')->in('kelas_prioritas', Entropy::KELAS, 'Kelas prioritas')
          ->maxLength('catatan', 255, 'Catatan');
        $v->validate();
        $d = ['penyakit_id' => (int) $v->value('penyakit_id'), 'kelas_prioritas' => $v->value('kelas_prioritas'), 'catatan' => (string) $v->value('catatan')];
        foreach (AtributRepository::KOLOM_KONDISI as $k) {
            $d[$k] = $v->value($k);
        }
        return $d;
    }
}
