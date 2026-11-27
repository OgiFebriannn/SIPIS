import { guard } from '../auth.js';
import { get, qs } from '../api.js';
import { $, esc, badgeKelas, tanggal, memuat, isiSelect, KELAS, KOLOM_KONDISI, namaKolom } from '../ui.js';

await guard('admin', { judul: 'Laporan', menu: 'laporan' });
const { data: penyakit } = await get('/penyakit');

const awalBulan = new Date(); awalBulan.setDate(1);
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

$('#konten').innerHTML = `
  <div class="judul-halaman no-print"><h1>Laporan Prioritas Penanganan</h1><p>Rekap hasil klasifikasi berdasarkan periode, kelas, dan penyakit.</p></div>
  <div class="kartu mb-3 no-print"><form class="kartu-body row g-3 align-items-end" id="filter">
    <div class="col-6 col-md-2"><label class="form-label" for="dari">Dari</label><input type="date" class="form-control" id="dari" name="dari" value="${iso(awalBulan)}"></div>
    <div class="col-6 col-md-2"><label class="form-label" for="sampai">Sampai</label><input type="date" class="form-control" id="sampai" name="sampai" value="${iso(new Date())}"></div>
    <div class="col-6 col-md-3"><label class="form-label" for="kelas">Kelas</label><select class="form-select" id="kelas" name="kelas"></select></div>
    <div class="col-6 col-md-3"><label class="form-label" for="penyakit_id">Penyakit</label><select class="form-select" id="penyakit_id" name="penyakit_id"></select></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-fill" type="submit">Tampilkan</button>
      <button class="btn btn-outline-primary" type="button" id="cetak" aria-label="Cetak laporan"><i class="bi bi-printer"></i></button></div>
  </form></div>
  <div id="laporan">${memuat()}</div>`;

isiSelect($('#kelas'), KELAS.map((k) => ({ value: k, label: k })), { kosong: 'Semua kelas' });
isiSelect($('#penyakit_id'), penyakit.map((p) => ({ value: p.id, label: p.nama_penyakit })), { kosong: 'Semua penyakit' });

async function muat() {
  const f = Object.fromEntries(new FormData($('#filter')).entries());
  const { data: d } = await get('/laporan' + qs(f));
  const periode = `${f.dari ? tanggal(f.dari, false) : 'awal'} – ${f.sampai ? tanggal(f.sampai, false) : 'sekarang'}`;
  $('#cetak').disabled = !d.jumlah;
  if (!d.jumlah) {
    $('#laporan').innerHTML = `<div class="kartu"><div class="kosong"><i class="bi bi-inbox"></i>Data belum tersedia untuk periode ini.</div></div>`;
    return;
  }
  $('#laporan').innerHTML = `
    <div class="kartu kartu-body">
      <div class="hanya-cetak text-center mb-3"><h2 class="h5 mb-0">Laporan Prioritas Penanganan Penyakit Daun Pisang</h2>
        <div>Sistem Penentuan Prioritas Penanganan Penyakit Daun Pisang (Decision Tree C4.5)</div><hr></div>
      <div class="d-flex flex-wrap gap-3 small mb-3"><span><strong>Periode:</strong> ${esc(periode)}</span>
        <span><strong>Dicetak:</strong> ${tanggal(d.dicetak_pada)}</span><span><strong>Jumlah klasifikasi:</strong> ${d.jumlah}</span></div>
      <div class="row g-3 mb-3">${KELAS.map((k) => `<div class="col-4"><div class="border rounded-3 p-3 text-center">${badgeKelas(k)}<div class="fs-3 fw-bold mt-1">${d.per_kelas[k]}</div></div></div>`).join('')}</div>
      <h3 class="h6">Rekap per penyakit</h3>
      <div class="table-responsive mb-3"><table class="table table-sm">
        <thead><tr><th>Penyakit</th>${KELAS.map((k) => `<th class="angka">${k}</th>`).join('')}<th class="angka">Total</th></tr></thead>
        <tbody>${Object.entries(d.per_penyakit).map(([n, r]) => `<tr><td>${esc(n)}</td>${KELAS.map((k) => `<td class="angka">${r[k]}</td>`).join('')}<td class="angka fw-semibold">${r.total}</td></tr>`).join('')}</tbody></table></div>
      <h3 class="h6">Rincian</h3>
      <div class="table-responsive"><table class="table table-sm">
        <thead><tr><th>No</th><th>Waktu</th><th>Pengguna</th><th>Penyakit</th>${KOLOM_KONDISI.map((k) => `<th>${namaKolom[k]}</th>`).join('')}<th>Aturan</th><th>Prioritas</th></tr></thead>
        <tbody>${d.rincian.map((r, i) => `<tr><td>${i + 1}</td><td class="text-nowrap">${tanggal(r.waktu)}</td><td>${esc(r.nama_pengguna)}</td><td>${esc(r.nama_penyakit)}</td>
          ${KOLOM_KONDISI.map((k) => `<td>${esc(r[k])}</td>`).join('')}<td><small>${esc(r.aturan_teks)}</small></td><td>${esc(r.kelas_hasil)}</td></tr>`).join('')}</tbody></table></div>
    </div>`;
}

$('#filter').onsubmit = (e) => { e.preventDefault(); muat(); };
$('#cetak').onclick = () => window.print();
await muat();
