<?php
declare(strict_types=1);

namespace Sipis\Services;

use Sipis\Core\HttpException;
use Sipis\Core\Validator;
use Sipis\Repositories\{AtributRepository, ModelRepository, PenyakitRepository, RekomendasiRepository, RiwayatRepository};
use Sipis\Services\C45\Classifier;

/** Klasifikasi kondisi kebun memakai model aktif + pengambilan rekomendasi tindakan. */
final class KlasifikasiService
{
    public const TINDAKAN_UMUM = [
        'Tinggi' => 'Penanganan segera',
        'Sedang' => 'Penanganan terjadwal',
        'Rendah' => 'Pemantauan rutin',
    ];

    public function __construct(
        private AtributRepository $atribut = new AtributRepository(),
        private ModelRepository $model = new ModelRepository(),
        private PenyakitRepository $penyakit = new PenyakitRepository(),
        private RekomendasiRepository $rekomendasi = new RekomendasiRepository(),
        private RiwayatRepository $riwayat = new RiwayatRepository(),
    ) {
    }

    /** Validasi + klasifikasi. Hasil berbentuk sesuai kontrak API. */
    public function klasifikasi(array $input): array
    {
        $v = new Validator($input);
        $this->atribut->validasiKondisi($v);
        $errors = $v->errors();
        if ($errors) {
            $kosong = array_filter($errors, fn($e) => str_ends_with($e, 'wajib diisi'));
            throw HttpException::validasi($errors, $kosong ? 'Data kondisi kebun belum lengkap' : 'Nilai kondisi kebun tidak sesuai pilihan');
        }

        $model = $this->model->aktif();
        if (!$model) {
            throw new HttpException(422, 'Model belum tersedia. Hubungi admin untuk membangun pohon keputusan.');
        }

        $penyakit = $this->penyakit->find((int) $input['penyakit_id']);
        $kodePerKolom = $this->atribut->kodePerKolom();
        $kasus = [];
        $nilaiInput = [];
        foreach ($kodePerKolom as $kolom => $kode) {
            if ($kolom === 'penyakit_id') {
                $kasus[$kode] = $penyakit['nama_penyakit'];
            } else {
                $kasus[$kode] = trim((string) $input[$kolom]);
                $nilaiInput[$kolom] = $kasus[$kode];
            }
        }

        $hasil = Classifier::classify($model['pohon'], $kasus);
        $aturan = null;
        foreach ($this->model->aturan($model['id']) as $a) {
            if ($a['kondisi'] === $hasil['kondisi']) {
                $aturan = $a;
                break;
            }
        }
        $kelas = $hasil['kelas'];

        return [
            'kelas'         => $kelas,
            'tindakan_umum' => self::TINDAKAN_UMUM[$kelas],
            'penyakit'      => [
                'id' => $penyakit['id'], 'nama_penyakit' => $penyakit['nama_penyakit'],
                'nama_latin' => $penyakit['nama_latin'], 'gejala' => $penyakit['gejala'], 'gambar' => $penyakit['gambar'],
            ],
            'input'       => $nilaiInput,
            'aturan'      => $aturan ? [
                'id' => $aturan['id'], 'no_aturan' => $aturan['no_aturan'],
                'kondisi_teks' => $aturan['kondisi_teks'], 'kelas_prioritas' => $aturan['kelas_prioritas'],
            ] : null,
            'jalur'       => $hasil['jalur'],
            'catatan'     => $hasil['catatan'] ?? null,
            'rekomendasi' => $this->rekomendasi->untuk($penyakit['id'], $kelas),
            'model'       => ['id' => $model['id'], 'jenis' => $model['jenis'], 'dibuat_pada' => $model['dibuat_pada']],
        ];
    }

    /** Klasifikasi ulang di server lalu simpan ke riwayat (kelas dari klien tidak dipercaya). */
    public function simpan(int $penggunaId, array $input): array
    {
        $h = $this->klasifikasi($input);
        $id = $this->riwayat->create([
            'pengguna_id' => $penggunaId,
            'penyakit_id' => $h['penyakit']['id'],
            'model_id'    => $h['model']['id'],
            'aturan_id'   => $h['aturan']['id'] ?? null,
            'kelas_hasil' => $h['kelas'],
            'aturan_teks' => $h['aturan'] ? $h['aturan']['no_aturan'] . ': ' . $h['aturan']['kondisi_teks'] : '-',
        ] + $h['input']);
        return ['id' => $id] + $h;
    }

    /** Detail riwayat dalam bentuk yang sama dengan hasil klasifikasi. */
    public function detailRiwayat(array $r): array
    {
        $kelas = $r['kelas_hasil'];
        [$no, $teks] = str_contains($r['aturan_teks'], ': ') ? explode(': ', $r['aturan_teks'], 2) : [null, $r['aturan_teks']];
        $penyakit = $this->penyakit->find($r['penyakit_id']);
        return [
            'id'            => $r['id'],
            'waktu'         => $r['waktu'],
            'pengguna'      => ['id' => $r['pengguna_id'], 'nama' => $r['nama_pengguna']],
            'kelas'         => $kelas,
            'tindakan_umum' => self::TINDAKAN_UMUM[$kelas],
            'penyakit'      => [
                'id' => $penyakit['id'], 'nama_penyakit' => $penyakit['nama_penyakit'],
                'nama_latin' => $penyakit['nama_latin'], 'gejala' => $penyakit['gejala'], 'gambar' => $penyakit['gambar'],
            ],
            'input'       => array_intersect_key($r, array_flip(AtributRepository::KOLOM_KONDISI)),
            'aturan'      => ['id' => $r['aturan_id'], 'no_aturan' => $no, 'kondisi_teks' => $teks, 'kelas_prioritas' => $kelas],
            'jalur'       => [],
            'rekomendasi' => $this->rekomendasi->untuk($r['penyakit_id'], $kelas),
            'model'       => ['id' => $r['model_id']],
        ];
    }
}
