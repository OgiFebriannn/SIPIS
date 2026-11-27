<?php
/**
 * Mengisi data awal SIPIS. Jalankan setelah schema.sql:
 *   php backend/database/seed.php
 *
 * Akun awal (khusus pengembangan — ganti password setelah login pertama):
 *   admin   / admin123    (peran admin / pakar)
 *   petani  / petani123   (peran pengguna)
 *
 * Rekomendasi di bawah adalah CONTOH dari kajian literatur umum dan harus
 * divalidasi / diganti pakar melalui menu Rekomendasi.
 */
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use Sipis\Controllers\DataLatihController;
use Sipis\Core\Database as DB;
use Sipis\Repositories\{PenggunaRepository, PenyakitRepository, RekomendasiRepository};
use Sipis\Services\ModelService;

$users = new PenggunaRepository();
foreach ([
    ['nama' => 'Administrator (Pakar)', 'username' => 'admin', 'password' => 'admin123', 'peran' => 'admin'],
    ['nama' => 'Petani Contoh', 'username' => 'petani', 'password' => 'petani123', 'peran' => 'pengguna'],
] as $u) {
    if (!$users->findForLogin($u['username'])) {
        $users->create($u + ['aktif' => true]);
        echo "Akun dibuat: {$u['username']}\n";
    }
}

DB::query("UPDATE penyakit SET gejala = ? WHERE nama_penyakit = 'Sigatoka'",
    ['Garis kecil kuning pucat sejajar tulang daun yang melebar menjadi bercak cokelat kehitaman berbentuk elips dengan pusat abu-abu; daun mengering dari tepi.']);
DB::query("UPDATE penyakit SET gejala = ? WHERE nama_penyakit = 'Pestalotiopsis'",
    ['Bercak cokelat tidak beraturan, sering bermula dari tepi atau luka daun, dengan titik-titik hitam (aservulus) di permukaan bercak.']);
DB::query("UPDATE penyakit SET gejala = ? WHERE nama_penyakit = 'Cordana'",
    ['Bercak besar oval berwarna cokelat pucat dengan cincin konsentris dan tepi kuning cerah; sering muncul di tepi daun tua.']);

$rek = [
    'Sigatoka' => [
        'Tinggi' => [
            ['sanitasi', 'Pangkas segera daun yang bergejala berat (lebih dari separuh helaian) dan musnahkan dengan dibenam atau dibakar jauh dari kebun.'],
            ['kimia', 'Aplikasikan fungisida sistemik sesuai dosis label, bergiliran antarbahan aktif berbeda golongan untuk mencegah resistensi patogen.'],
            ['kultur_teknis', 'Perbaiki drainase dan kurangi anakan berlebih agar kelembapan di bawah tajuk turun.'],
            ['pemantauan', 'Periksa ulang seluruh rumpun setiap minggu sampai gejala baru tidak muncul lagi.'],
        ],
        'Sedang' => [
            ['sanitasi', 'Buang bagian daun yang bergejala (pangkas sebagian) dan kumpulkan sisa daun dari lantai kebun.'],
            ['kultur_teknis', 'Atur jarak dan jumlah anakan (maksimal 3 per rumpun) serta bersihkan gulma untuk memperlancar sirkulasi udara.'],
            ['hayati', 'Gunakan agen hayati seperti Trichoderma sp. atau Bacillus subtilis secara terjadwal sebagai pengganti sebagian fungisida.'],
            ['pemantauan', 'Lakukan pemantauan setiap dua minggu, terutama setelah periode hujan.'],
        ],
        'Rendah' => [
            ['pemantauan', 'Pantau rutin daun muda (daun ke-3 sampai ke-5) setiap bulan untuk mendeteksi garis kuning awal.'],
            ['sanitasi', 'Buang daun tua yang mengering dan jaga kebersihan kebun.'],
        ],
    ],
    'Pestalotiopsis' => [
        'Tinggi' => [
            ['sanitasi', 'Potong dan musnahkan daun bergejala, terutama yang bercaknya meluas dari tepi atau luka.'],
            ['kimia', 'Semprot fungisida kontak atau sistemik sesuai anjuran label pada tanaman di sekitar sumber serangan.'],
            ['kultur_teknis', 'Kurangi luka mekanis pada daun dan berikan pemupukan berimbang (terutama kalium) agar tanaman tidak stres.'],
            ['pemantauan', 'Pantau mingguan sampai penyebaran berhenti.'],
        ],
        'Sedang' => [
            ['sanitasi', 'Buang bagian daun bergejala dan bersihkan sisa tanaman yang terinfeksi.'],
            ['kultur_teknis', 'Perbaiki pemupukan berimbang dan hindari kelembapan berlebih di sekitar rumpun.'],
            ['hayati', 'Aplikasikan agen hayati (Trichoderma sp.) pada tanah dan sisa tanaman.'],
        ],
        'Rendah' => [
            ['pemantauan', 'Pantau rutin daun yang terluka atau tua setiap bulan.'],
            ['sanitasi', 'Jaga kebersihan kebun dan buang daun yang rusak.'],
        ],
    ],
    'Cordana' => [
        'Tinggi' => [
            ['sanitasi', 'Pangkas dan musnahkan daun tua yang bergejala berat untuk mengurangi sumber spora.'],
            ['kimia', 'Gunakan fungisida kontak sesuai dosis label secara berkala selama kondisi lembap.'],
            ['kultur_teknis', 'Jarangkan tanaman dan perbaiki drainase agar daun cepat kering setelah hujan.'],
            ['pemantauan', 'Periksa seluruh rumpun setiap minggu.'],
        ],
        'Sedang' => [
            ['sanitasi', 'Buang daun tua bergejala dan sisa daun di lantai kebun.'],
            ['kultur_teknis', 'Atur jarak tanam dan anakan serta kendalikan gulma.'],
            ['pemantauan', 'Pantau setiap dua minggu terutama saat musim hujan.'],
        ],
        'Rendah' => [
            ['pemantauan', 'Pantau rutin daun tua setiap bulan.'],
            ['sanitasi', 'Buang daun tua yang mengering.'],
        ],
    ],
];

$idPenyakit = array_flip((new PenyakitRepository())->namaById());
$rekRepo = new RekomendasiRepository();
if ((int) DB::value('SELECT COUNT(*) FROM rekomendasi') === 0) {
    $n = 0;
    foreach ($rek as $penyakit => $perKelas) {
        foreach ($perKelas as $kelas => $daftar) {
            foreach ($daftar as $i => [$kategori, $tindakan]) {
                $rekRepo->create(['penyakit_id' => $idPenyakit[$penyakit], 'kelas_prioritas' => $kelas,
                    'urutan' => $i + 1, 'kategori' => $kategori, 'tindakan' => $tindakan]);
                $n++;
            }
        }
    }
    echo "Rekomendasi contoh dibuat: $n\n";
}

if ((int) DB::value('SELECT COUNT(*) FROM data_latih') === 0) {
    echo 'Data latih ilustrasi dimuat: ' . DataLatihController::isiIlustrasi() . "\n";
}

if (!DB::value('SELECT COUNT(*) FROM model')) {
    $admin = $users->findForLogin('admin');
    $hasil = (new ModelService())->bangun((int) $admin['id']);
    echo "Model awal dibangun (pruning: {$hasil['pruning']['jumlah_simpul']} simpul, {$hasil['pruning']['jumlah_daun']} daun)\n";
}

echo "Seed selesai.\n";
