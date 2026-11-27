<?php
/**
 * Uji asap API lewat HTTP, mengikuti skenario black box Tabel 2.12 proposal.
 * Jalankan dari D:\SIPIS:   php backend/tests/api_smoke_test.php
 *
 * Tes ini TIDAK menyentuh database sipis_db. Skrip membuat ulang database terpisah
 * `sipis_test` (schema + seed), menyalakan server uji sendiri di port 8765 dengan
 * SIPIS_DB_NAME=sipis_test, menjalankan semua skenario, lalu mematikan server.
 */
declare(strict_types=1);

const DB_TES = 'sipis_test';
const PORT_TES = 8765;
$root = dirname(__DIR__, 2);

// ---- Siapkan database uji
putenv('SIPIS_DB_NAME=' . DB_TES);
require dirname(__DIR__) . '/bootstrap.php';
$c = config('db');
$pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec(str_replace('sipis_db', DB_TES, file_get_contents("$root/backend/database/schema.sql")));
unset($pdo);
$seed = proc_open([PHP_BINARY, "$root/backend/database/seed.php"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipa, $root, ['SIPIS_DB_NAME' => DB_TES] + getenv());
$keluaranSeed = stream_get_contents($pipa[1]) . stream_get_contents($pipa[2]);
if (proc_close($seed) !== 0) {
    fwrite(STDERR, "Seed database uji gagal:\n$keluaranSeed");
    exit(2);
}

// ---- Nyalakan server uji
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . PORT_TES, '-t', 'frontend', 'backend/dev-router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']], $pipaServer, $root, ['SIPIS_DB_NAME' => DB_TES] + getenv());
register_shutdown_function(fn() => is_resource($server) && proc_terminate($server));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', PORT_TES, $e1, $e2, 0.2); $i++) {
    usleep(100000);
}
echo 'Database uji: ' . DB_TES . ', server uji: http://127.0.0.1:' . PORT_TES . "\n\n";

$base = 'http://127.0.0.1:' . PORT_TES . '/api';
$gagal = 0;
$total = 0;

final class Klien
{
    private array $cookie = [];
    public function __construct(private string $base) {}

    public function req(string $method, string $path, ?array $body = null): array
    {
        $headers = ['Accept: application/json'];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        if ($this->cookie) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($this->cookie), $this->cookie));
        }
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'ignore_errors' => true,
            'content' => $body !== null ? json_encode($body) : '', 'timeout' => 30,
        ]]);
        $raw = file_get_contents($this->base . $path, false, $ctx);
        $status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) $status = (int) $m[1];
            if (preg_match('#^Set-Cookie: ([^=]+)=([^;]*)#i', $h, $m)) {
                if ($m[2] === '' || str_contains(strtolower($h), 'expires=thu, 01 jan 1970') || str_contains($h, 'deleted')) unset($this->cookie[$m[1]]);
                else $this->cookie[$m[1]] = $m[2];
            }
        }
        return [$status, json_decode((string) $raw, true) ?? ['raw' => $raw]];
    }
}

function cek(string $no, string $nama, bool $ok, string $detail = ''): void
{
    global $gagal, $total;
    $total++;
    if (!$ok) $gagal++;
    printf("%-6s [%s] %s%s\n", $ok ? 'LULUS' : 'GAGAL', $no, $nama, $detail ? "  ($detail)" : '');
}

$admin = new Klien($base);
$tamu = new Klien($base);
$petani = new Klien($base);

// ---- Login (BB 1–3)
[$s, $j] = $admin->req('POST', '/auth/login', ['username' => 'admin', 'password' => 'salah']);
cek('2', 'Login password salah ditolak', $s === 401 && $j['pesan'] === 'Username atau password salah', "$s");
[$s, $j] = $admin->req('POST', '/auth/login', ['username' => '', 'password' => '']);
cek('3', 'Login kosong → validasi wajib diisi', $s === 422 && isset($j['errors']['username'], $j['errors']['password']), "$s");
[$s, $j] = $admin->req('POST', '/auth/login', ['username' => 'admin', 'password' => 'admin123']);
cek('1', 'Login admin benar', $s === 200 && ($j['data']['peran'] ?? '') === 'admin', "$s");
[$s, $j] = $petani->req('POST', '/auth/login', ['username' => 'petani', 'password' => 'petani123']);
cek('1b', 'Login pengguna benar', $s === 200 && ($j['data']['peran'] ?? '') === 'pengguna', "$s");

// ---- Hak akses (BB 34–35)
[$s] = $tamu->req('GET', '/dashboard');
cek('34', 'Belum login → 401', $s === 401, "$s");
[$s] = $petani->req('GET', '/data-latih');
cek('35', 'Pengguna ke data latih (admin) → 403', $s === 403, "$s");

// ---- Dashboard (BB 4)
[$s, $j] = $admin->req('GET', '/dashboard');
cek('4', 'Dashboard admin berisi ringkasan', $s === 200 && isset($j['data']['jumlah_penyakit'], $j['data']['jumlah_data_latih']), "$s");

// ---- Data penyakit (BB 5–8)
[$s, $j] = $admin->req('POST', '/penyakit', ['nama_penyakit' => 'Uji Penyakit ' . time(), 'deskripsi' => 'uji']);
$pid = $j['data']['id'] ?? 0;
cek('5', 'Tambah penyakit', $s === 201 && $pid > 0, "$s");
[$s, $j] = $admin->req('PUT', "/penyakit/$pid", ['nama_penyakit' => 'Uji Penyakit Ubah ' . time(), 'deskripsi' => 'diubah']);
cek('6', 'Ubah penyakit', $s === 200 && ($j['data']['deskripsi'] ?? '') === 'diubah', "$s");
[$s, $j] = $admin->req('POST', '/penyakit', ['nama_penyakit' => '']);
cek('8', 'Penyakit tanpa nama ditolak', $s === 422 && isset($j['errors']['nama_penyakit']), "$s");
[$s, $j] = $admin->req('GET', '/penyakit');
$sigatoka = null;
foreach ($j['data'] as $p) if ($p['nama_penyakit'] === 'Sigatoka') $sigatoka = $p['id'];
[$s, $j] = $admin->req('DELETE', "/penyakit/$sigatoka");
cek('7a', 'Hapus penyakit yang dipakai data latih → ditolak', $s === 409, "$s");
[$s] = $admin->req('DELETE', "/penyakit/$pid");
cek('7b', 'Hapus penyakit tak terpakai', $s === 200, "$s");

// ---- Rekomendasi (BB 9–10)
[$s, $j] = $admin->req('POST', '/rekomendasi', ['penyakit_id' => $sigatoka, 'kelas_prioritas' => 'Tinggi', 'kategori' => 'sanitasi', 'tindakan' => 'Tindakan uji']);
$rid = $j['data']['id'] ?? 0;
cek('9', 'Tambah rekomendasi', $s === 201, "$s");
[$s, $j] = $admin->req('POST', '/rekomendasi', ['penyakit_id' => $sigatoka, 'kelas_prioritas' => 'Tinggi', 'kategori' => 'sanitasi', 'tindakan' => '']);
cek('10', 'Rekomendasi tanpa tindakan ditolak', $s === 422 && isset($j['errors']['tindakan']), "$s");
$admin->req('DELETE', "/rekomendasi/$rid");

// ---- Atribut (BB 11–12)
[$s, $j] = $admin->req('GET', '/atribut');
$a2 = null;
foreach ($j['data'] as $a) if ($a['kode'] === 'A2') $a2 = $a;
cek('11', 'Daftar atribut + nilai', $s === 200 && count($j['data']) === 5 && count($a2['nilai']) === 3, "$s");
[$s, $j] = $admin->req('PUT', "/atribut/{$a2['id']}", ['kode' => 'A2', 'nama_atribut' => 'Luas kebun terdampak', 'satuan' => $a2['satuan'], 'petunjuk' => $a2['petunjuk'], 'urutan' => 2]);
cek('12', 'Ubah nama atribut', $s === 200, "$s");

// ---- Data latih (BB 13–18)
$baris = ['penyakit_id' => $sigatoka, 'curah_hujan' => 'Tinggi', 'luas_terdampak' => 'Luas', 'jarak_tanam' => 'Rapat', 'fase_pertumbuhan' => 'Vegetatif', 'kelas_prioritas' => 'Sedang'];
[$s, $j] = $admin->req('POST', '/data-latih', $baris);
$did = $j['data']['id'] ?? 0;
cek('13', 'Tambah data latih lengkap', $s === 201, "$s");
[$s, $j] = $admin->req('POST', '/data-latih', ['fase_pertumbuhan' => ''] + $baris);
cek('14', 'Data latih tanpa fase ditolak', $s === 422 && isset($j['errors']['fase_pertumbuhan']), "$s");
[$s, $j] = $admin->req('POST', '/data-latih', ['fase_pertumbuhan' => 'Panen Raya'] + $baris);
cek('15', 'Nilai di luar pilihan ditolak', $s === 422 && str_contains($j['errors']['fase_pertumbuhan'] ?? '', 'tidak sesuai'), "$s");
[$s, $j] = $admin->req('POST', '/data-latih', ['kelas_prioritas' => ''] + $baris);
cek('16', 'Data latih tanpa kelas ditolak', $s === 422 && isset($j['errors']['kelas_prioritas']), "$s");
[$s, $j] = $admin->req('PUT', "/data-latih/$did", ['kelas_prioritas' => 'Tinggi'] + $baris);
cek('17', 'Ubah data latih', $s === 200 && $j['data']['kelas_prioritas'] === 'Tinggi', "$s");
[$s] = $admin->req('DELETE', "/data-latih/$did");
cek('18', 'Hapus data latih', $s === 200, "$s");

// ---- Bangun pohon (BB 19, 22–23) dengan data ilustrasi
[$s] = $admin->req('POST', '/data-latih/ilustrasi', ['konfirmasi' => true]);
cek('-', 'Muat data ilustrasi', $s === 200, "$s");
[$s, $j] = $admin->req('POST', '/model/bangun');
$aturan = array_map(fn($a) => $a['no_aturan'] . ':' . $a['kondisi_teks'] . '→' . $a['kelas_prioritas'], $j['data']['aturan'] ?? []);
cek('19', 'Bangun pohon menampilkan perhitungan & pohon', $s === 200 && isset($j['data']['perhitungan']['simpul'][0]['entropy']), "$s");
cek('22', 'Aturan sesuai Tabel 2.10', $aturan === ['R1:JIKA A3 = Rapat→Tinggi', 'R2:JIKA A3 = Renggang→Rendah', 'R3:JIKA A3 = Sedang→Sedang'], implode(' | ', $aturan));
[$s, $j] = $admin->req('GET', '/model/aktif');
cek('23', 'Halaman pohon & aturan', $s === 200 && $j['data']['pohon']['atribut'] === 'A3' && $j['data']['pohon_penuh'] !== null, "$s");

// ---- Klasifikasi (BB 26–28)
$input = ['penyakit_id' => $sigatoka, 'curah_hujan' => 'Tinggi', 'luas_terdampak' => 'Sedang', 'jarak_tanam' => 'Sedang', 'fase_pertumbuhan' => 'Vegetatif'];
[$s, $j] = $petani->req('POST', '/klasifikasi', $input);
cek('26', 'Klasifikasi contoh → Sedang, R3, ada rekomendasi', $s === 200 && $j['data']['kelas'] === 'Sedang' && $j['data']['aturan']['no_aturan'] === 'R3' && count($j['data']['rekomendasi']) > 0,
    ($j['data']['kelas'] ?? '-') . ' ' . ($j['data']['aturan']['no_aturan'] ?? '-'));
[$s, $j] = $petani->req('POST', '/klasifikasi', ['jarak_tanam' => ''] + $input);
cek('27', 'Isian kosong → data belum lengkap', $s === 422 && $j['pesan'] === 'Data kondisi kebun belum lengkap', "$s");
[$s, $j] = $petani->req('POST', '/klasifikasi', ['fase_pertumbuhan' => 'Tidak Ada'] + $input);
cek('28', 'Nilai tidak terdaftar ditolak', $s === 422 && isset($j['errors']['fase_pertumbuhan']), "$s");

// ---- Riwayat (BB 30)
[$s, $j] = $petani->req('POST', '/riwayat', $input);
$rwId = $j['data']['id'] ?? 0;
cek('30a', 'Simpan riwayat', $s === 201 && $rwId > 0, "$s");
[$s, $j] = $petani->req('GET', '/riwayat');
$milik = array_unique(array_column($j['data'] ?? [], 'nama_pengguna'));
cek('30', 'Riwayat hanya milik pengguna', $s === 200 && $milik === ['Petani Contoh'], implode(',', $milik));
[$s] = $petani->req('GET', "/riwayat/$rwId");
cek('30b', 'Detail riwayat sendiri', $s === 200, "$s");

// ---- Uji model (BB 24)
[$s, $j] = $admin->req('POST', '/evaluasi/jalankan', ['k' => 10, 'seed' => 42]);
cek('24', 'Evaluasi 10-fold menampilkan confusion matrix & metrik', $s === 200 && isset($j['data']['confusion']['pruning'], $j['data']['precision_macro']),
    isset($j['data']) ? sprintf('penuh %.4f, pruning %.4f, terpilih %s', $j['data']['akurasi_penuh'], $j['data']['akurasi_pruning'], $j['data']['jenis_terpilih']) : "$s");

// ---- Laporan (BB 31–32)
[$s, $j] = $admin->req('GET', '/laporan');
cek('31', 'Laporan berisi rekap', $s === 200 && $j['data']['jumlah'] >= 1, "$s");
[$s, $j] = $admin->req('GET', '/laporan?dari=2000-01-01&sampai=2000-01-02');
cek('32', 'Laporan kosong → pesan data belum tersedia', $s === 200 && $j['data']['jumlah'] === 0 && $j['data']['pesan'] !== null, "$s");

// ---- Kasus data kurang / satu kelas (BB 20, 21, 25, 29) — dicek lalu data dipulihkan
[, $j] = $admin->req('GET', '/data-latih?per_page=500');
foreach ($j['data'] as $d) $admin->req('DELETE', "/data-latih/{$d['id']}");
[$s, $j] = $admin->req('POST', '/model/bangun');
cek('20', 'Bangun pohon tanpa data → pesan data belum cukup', $s === 422 && str_contains($j['pesan'], 'belum cukup'), "$s");
[$s, $j] = $admin->req('POST', '/evaluasi/jalankan', ['k' => 10]);
cek('25', 'Evaluasi data kurang → pesan belum mencukupi', $s === 422 && str_contains($j['pesan'], 'belum mencukupi'), "$s");
for ($i = 0; $i < 5; $i++) $admin->req('POST', '/data-latih', ['kelas_prioritas' => 'Rendah'] + $baris);
[$s, $j] = $admin->req('POST', '/model/bangun');
cek('21', 'Semua data satu kelas → satu daun + info', $s === 200 && $j['data']['pohon']['tipe'] === 'daun' && $j['data']['info'] !== null, "$s");
$admin->req('POST', '/data-latih/ilustrasi', ['konfirmasi' => true]);
$admin->req('POST', '/model/bangun');

// ---- Logout (BB 33)
[$s] = $petani->req('POST', '/auth/logout');
[$s2] = $petani->req('GET', '/auth/me');
cek('33', 'Logout lalu sesi berakhir', $s === 200 && $s2 === 401, "$s/$s2");

printf("\n%d dari %d skenario lulus.\n", $total - $gagal, $total);
exit($gagal ? 1 : 0);
