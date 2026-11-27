<?php
declare(strict_types=1);

namespace Sipis\Controllers;

use Sipis\Core\{Auth, HttpException, Request, Response, Validator};
use Sipis\Repositories\EvaluasiRepository;
use Sipis\Services\EvaluasiService;

final class EvaluasiController
{
    public function jalankan(Request $req): void
    {
        $v = new Validator($req->body());
        $v->integer('k', 'Jumlah lipatan (k)', 2)->integer('seed', 'Seed', 0)->validate();
        $k = (int) ($req->input('k') ?: config('c45.k'));
        if ($k > 20) {
            throw HttpException::validasi(['k' => 'Jumlah lipatan maksimal 20']);
        }
        $seedIn = $req->input('seed');
        $seed = ($seedIn === null || $seedIn === '') ? (int) config('c45.seed') : (int) $seedIn;
        Response::ok((new EvaluasiService())->jalankan(Auth::id(), $k, $seed));
    }

    public function terakhir(Request $req): void
    {
        $e = (new EvaluasiRepository())->terakhir();
        if (!$e) {
            throw new HttpException(422, 'Model belum pernah dievaluasi. Jalankan evaluasi terlebih dahulu.');
        }
        Response::ok($e);
    }
}
