<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Auth, HttpException, Request, Response};
use Sipis\Repositories\RiwayatRepository;
use Sipis\Services\KlasifikasiService;

final class KlasifikasiController
{
    /** POST /klasifikasi — hasil tanpa disimpan. */
    public function klasifikasi(Request $req): void
    {
        Response::ok((new KlasifikasiService())->klasifikasi($req->body()));
    }

    /** POST /riwayat — klasifikasi ulang di server lalu simpan. */
    public function simpan(Request $req): void
    {
        Response::ok((new KlasifikasiService())->simpan(Auth::id(), $req->body()), null, 201);
    }

    /** GET /riwayat — pengguna hanya melihat miliknya; admin melihat semua. */
    public function riwayat(Request $req): void
    {
        [$page, $per, $offset] = $req->pagination(20, 200);
        $f = [
            'kelas' => $req->query('kelas'), 'penyakit_id' => $req->query('penyakit_id'),
            'dari' => $this->tanggal($req->query('dari')), 'sampai' => $this->tanggal($req->query('sampai')),
            'pengguna_id' => Auth::isAdmin() ? $req->query('pengguna_id') : Auth::id(),
        ];
        [$rows, $total] = (new RiwayatRepository())->list($f, $per, $offset);
        Response::ok($rows, ['page' => $page, 'per_page' => $per, 'total' => $total]);
    }

    public function detail(Request $req): void
    {
        $r = (new RiwayatRepository())->find($req->intParam('id'));
        // Riwayat milik orang lain dilaporkan "tidak ditemukan" agar keberadaannya tidak bocor.
        if (!$r || (!Auth::isAdmin() && $r['pengguna_id'] !== Auth::id())) {
            throw HttpException::tidakDitemukan('Riwayat klasifikasi');
        }
        Response::ok((new KlasifikasiService())->detailRiwayat($r));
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
