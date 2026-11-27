<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{HttpException, Request, Response};
use Sipis\Repositories\RiwayatRepository;

final class LaporanController
{
    public function index(Request $req): void
    {
        $f = [
            'dari' => $this->tanggal($req->query('dari')), 'sampai' => $this->tanggal($req->query('sampai')),
            'kelas' => $req->query('kelas'), 'penyakit_id' => $req->query('penyakit_id'),
        ];
        $rows = (new RiwayatRepository())->semua($f);

        $perKelas = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0];
        $perPenyakit = [];
        foreach ($rows as $r) {
            $perKelas[$r['kelas_hasil']]++;
            $perPenyakit[$r['nama_penyakit']] ??= ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0, 'total' => 0];
            $perPenyakit[$r['nama_penyakit']][$r['kelas_hasil']]++;
            $perPenyakit[$r['nama_penyakit']]['total']++;
        }

        Response::ok([
            'filter'       => $f,
            'jumlah'       => count($rows),
            'per_kelas'    => $perKelas,
            'per_penyakit' => $perPenyakit,
            'rincian'      => $rows,
            'dicetak_pada' => date('Y-m-d H:i:s'),
            'pesan'        => $rows ? null : 'Data belum tersedia untuk filter yang dipilih',
        ]);
    }

    private function tanggal(?string $t): ?string
    {
        if (!$t) {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $t);
        if (!$d || $d->format('Y-m-d') !== $t) {
            throw HttpException::validasi(['tanggal' => 'Format tanggal harus YYYY-MM-DD']);
        }
        return $t;
    }
}
