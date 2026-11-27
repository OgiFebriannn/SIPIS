<?php
/**
 * Pengujian perbandingan output dengan perhitungan manual (subbab 2.3.8 a).
 * Tidak memerlukan database.  Jalankan:  php backend/tests/c45_fixture_test.php
 */
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use Sipis\Services\C45\{Classifier, CrossValidator, Pruner, RuleExtractor, TreeBuilder};

$fixtureFile = __DIR__ . '/../../.claude/skills/sipis-backend/references/fixture-ilustrasi.json';
if (!is_file($fixtureFile)) {
    $fixtureFile = __DIR__ . '/../database/data-ilustrasi.json'; // salinan identik, ikut di repo
}
$fx = json_decode(file_get_contents($fixtureFile), true, flags: JSON_THROW_ON_ERROR);
$h = $fx['harapan'];

$gagal = 0;
$total = 0;
function cek(string $nama, bool $ok, string $detail = ''): void
{
    global $gagal, $total;
    $total++;
    if (!$ok) {
        $gagal++;
    }
    printf("%-6s %s%s\n", $ok ? 'LULUS' : 'GAGAL', $nama, $detail !== '' ? "  ($detail)" : '');
}
function dekat(string $nama, float $aktual, float $harap, float $tol = 0.00005): void
{
    cek($nama, abs($aktual - $harap) <= $tol, sprintf('sistem %.4f, manual %.4f', $aktual, $harap));
}
function struktur(array $n): string
{
    if ($n['tipe'] === 'daun') {
        return $n['kelas'];
    }
    return $n['atribut'] . '{' . implode(', ', array_map(fn($c) => $c['nilai'] . ':' . struktur($c['anak']), $n['cabang'])) . '}';
}

$kasus = array_map(fn($d) => ['id' => $d['no'], 'A1' => $d['A1'], 'A2' => $d['A2'], 'A3' => $d['A3'],
    'A4' => $d['A4'], 'A5' => $d['A5'], 'kelas' => $d['kelas']], $fx['data']);
$domain = [
    'A1' => ['Rendah', 'Sedang', 'Tinggi'],
    'A2' => ['Sempit', 'Sedang', 'Luas'],
    'A3' => ['Rapat', 'Sedang', 'Renggang'],
    'A4' => ['Vegetatif', 'Generatif Awal', 'Menjelang Panen'],
    'A5' => ['Sigatoka', 'Pestalotiopsis', 'Cordana'],
];

echo "== Pohon penuh ==\n";
$build = (new TreeBuilder($domain))->build($kasus);
$penuh = $build['pohon'];
$hitung = $build['perhitungan'];

$akar = $hitung[0];
dekat('Entropy akar', $akar['entropy'], $h['akar']['entropy']);
foreach ($akar['atribut'] as $a) {
    $e = $h['akar']['atribut'][$a['kode']];
    dekat("Akar {$a['kode']} gain", $a['gain'], $e['gain']);
    dekat("Akar {$a['kode']} split info", $a['split_info'], $e['split_info']);
    dekat("Akar {$a['kode']} gain ratio", $a['gain_ratio'], $e['gain_ratio']);
}
dekat('Akar rata-rata gain', $akar['rata_rata_gain'], $h['akar']['rata_rata_gain']);
cek('Akar atribut terpilih', $akar['terpilih'] === $h['akar']['terpilih'], (string) $akar['terpilih']);

$cab = null;
foreach ($hitung as $s) {
    if ($s['jalur'] === [['kode' => 'A3', 'nilai' => 'Sedang']]) {
        $cab = $s;
    }
}
cek('Perhitungan cabang A3 = Sedang ada', $cab !== null);
if ($cab) {
    dekat('Cabang entropy', $cab['entropy'], $h['cabang_A3_Sedang']['entropy']);
    foreach ($cab['atribut'] as $a) {
        $e = $h['cabang_A3_Sedang']['atribut'][$a['kode']];
        dekat("Cabang {$a['kode']} gain", $a['gain'], $e['gain']);
        dekat("Cabang {$a['kode']} split info", $a['split_info'], $e['split_info']);
        dekat("Cabang {$a['kode']} gain ratio", $a['gain_ratio'], $e['gain_ratio']);
        cek("Cabang {$a['kode']} pemisahan sah", $a['pemisahan_sah'] === $e['pemisahan_sah']);
    }
    dekat('Cabang rata-rata gain', $cab['rata_rata_gain'], $h['cabang_A3_Sedang']['rata_rata_gain']);
    cek('Cabang atribut terpilih', $cab['terpilih'] === $h['cabang_A3_Sedang']['terpilih'], (string) $cab['terpilih']);
}

$strukturPenuh = struktur($penuh);
cek('Struktur pohon penuh', $strukturPenuh === 'A3{Rapat:Tinggi, Renggang:Rendah, Sedang:A2{Luas:Sedang, Sedang:Sedang, Sempit:Rendah}}', $strukturPenuh);
[$simpul, $daun] = TreeBuilder::hitung($penuh);
cek('Jumlah simpul/daun pohon penuh', $simpul === $h['pohon_penuh']['jumlah_simpul'] && $daun === $h['pohon_penuh']['jumlah_daun'], "$simpul/$daun");
$benar = count(array_filter($kasus, fn($k) => Classifier::classify($penuh, $k)['kelas'] === $k['kelas']));
cek('Pohon penuh benar pada data latih', $benar === $h['pohon_penuh']['benar_data_latih'], "$benar/14");

echo "\n== Pruning ==\n";
$pr = (new Pruner())->prune($penuh);
$pruning = $pr['pohon'];
$catA2 = null;
$catAkar = null;
foreach ($pr['catatan'] as $c) {
    if ($c['atribut'] === 'A2') $catA2 = $c;
    if ($c['atribut'] === 'A3') $catAkar = $c;
}
$tol2 = 0.005;
foreach ($h['pruning']['daun'] as $d) {
    $row = null;
    foreach ($catA2['daun'] ?? [] as $r) {
        if ($r['simpul'] === str_replace('=', ' = ', $d['simpul'])) $row = $r;
    }
    cek("Daun {$d['simpul']} ada", $row !== null);
    if ($row) {
        dekat("Daun {$d['simpul']} U", $row['U'], $d['U'], $tol2);
        dekat("Daun {$d['simpul']} E+U", $row['total'], $d['E_plus_U'], $tol2);
    }
}
dekat('Estimasi subpohon A2', $catA2['subpohon'] ?? -1, $h['pruning']['subpohon_A2'], $tol2);
dekat('Estimasi ganti satu daun Sedang', $catA2['ganti_daun']['total'] ?? -1, $h['pruning']['ganti_satu_daun_Sedang']['E_plus_U'], $tol2);
cek('Subpohon A2 dipangkas', ($catA2['dipangkas'] ?? null) === true);
dekat('Estimasi tiga daun akar', $catAkar['subpohon'] ?? -1, $h['pruning']['akar_tiga_daun'], $tol2);
dekat('Estimasi akar jadi satu daun', $catAkar['ganti_daun']['total'] ?? -1, $h['pruning']['akar_jadi_satu_daun']['E_plus_U'], $tol2);
cek('Akar tidak dipangkas', ($catAkar['dipangkas'] ?? null) === false);

$strukturPr = struktur($pruning);
cek('Struktur pohon pruning', $strukturPr === 'A3{Rapat:Tinggi, Renggang:Rendah, Sedang:Sedang}', $strukturPr);
$aturan = RuleExtractor::extract($pruning);
cek('Jumlah aturan', count($aturan) === 3, (string) count($aturan));
foreach ($h['pohon_pruning']['aturan'] as $i => $e) {
    $a = $aturan[$i] ?? null;
    cek("Aturan {$e['no']}", $a && $a['no'] === $e['no'] && $a['kondisi_teks'] === $e['kondisi'] && $a['kelas'] === $e['kelas'],
        $a ? "{$a['no']}: {$a['kondisi_teks']} → {$a['kelas']}" : '-');
}
$salah = [];
foreach ($kasus as $k) {
    if (Classifier::classify($pruning, $k)['kelas'] !== $k['kelas']) $salah[] = $k['id'];
}
dekat('Akurasi data latih pohon pruning', (14 - count($salah)) / 14, $h['pohon_pruning']['akurasi_latih']);
cek('Data salah klasifikasi No. 13 & 14', $salah === $h['pohon_pruning']['salah'], implode(',', $salah));

echo "\n== Klasifikasi contoh ==\n";
$ci = $h['contoh_klasifikasi'];
$k = Classifier::classify($pruning, $ci['input']);
$aturanCocok = array_values(array_filter($aturan, fn($a) => $a['kondisi'] === $k['kondisi']));
cek('Kelas contoh', $k['kelas'] === $ci['kelas'], $k['kelas']);
cek('Aturan contoh', ($aturanCocok[0]['no'] ?? null) === $ci['aturan'], $aturanCocok[0]['no'] ?? '-');

echo "\n== Kasus khusus ==\n";
$satuKelas = array_map(fn($x) => ['kelas' => 'Rendah'] + $x, $kasus);
$p1 = (new TreeBuilder($domain))->build($satuKelas)['pohon'];
cek('Semua data satu kelas → satu daun', $p1['tipe'] === 'daun' && $p1['kelas'] === 'Rendah');
$a1 = RuleExtractor::extract($p1);
cek('Pohon satu daun → satu aturan', count($a1) === 1 && $a1[0]['kondisi_teks'] === 'JIKA (semua kondisi)');

echo "\n== Cross validation ==\n";
$cv = new CrossValidator($domain);
$r1 = $cv->run($kasus, 10, 42);
$r2 = $cv->run($kasus, 10, 42);
cek('CV deterministik (seed sama → hasil sama)', $r1 === $r2);
$ukuran = array_count_values($r1['fold']);
cek('Semua data mendapat fold', count($r1['fold']) === 14 && max($ukuran) - min($ukuran) <= 1, json_encode($ukuran));
$nUji = array_sum(array_column($r1['per_fold'], 'n_uji'));
cek('Setiap data diuji tepat sekali', $nUji === 14);
$totalCm = array_sum(array_map('array_sum', $r1['pruning']['confusion']));
cek('Confusion matrix berisi 14 prediksi', $totalCm === 14);
printf("       info: akurasi CV penuh %.4f ± %.4f, pruning %.4f ± %.4f\n",
    $r1['penuh']['akurasi_rata'], $r1['penuh']['akurasi_std'], $r1['pruning']['akurasi_rata'], $r1['pruning']['akurasi_std']);

printf("\n%d dari %d pemeriksaan lulus.\n", $total - $gagal, $total);
exit($gagal ? 1 : 0);
