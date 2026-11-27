// Riwayat klasifikasi — dipakai admin (semua riwayat) dan pengguna (milik sendiri).
import { guard } from '../auth.js';
import { get, qs } from '../api.js';
import { renderHasil } from '../hasil-view.js';
import { $, $$, esc, badgeKelas, tanggal, memuat, kosong, paginasi, isiSelect, KELAS, KOLOM_KONDISI, namaKolom } from '../ui.js';

const admin = location.pathname.startsWith('/admin/');
await guard(admin ? 'admin' : 'pengguna', { judul: 'Riwayat Klasifikasi', menu: 'riwayat' });

const [{ data: penyakit }, pengguna] = await Promise.all([
  get('/penyakit'), admin ? get('/pengguna').then((r) => r.data) : Promise.resolve([]),
]);
const state = { kelas: '', penyakit_id: '', pengguna_id: '', dari: '', sampai: '', page: 1, per_page: 15 };

$('#konten').innerHTML = `
  <div class="judul-halaman"><h1>Riwayat Klasifikasi</h1>
    <p>${admin ? 'Seluruh hasil klasifikasi yang disimpan pengguna.' : 'Hasil klasifikasi yang pernah Anda simpan.'}</p></div>
  <div class="kartu">
    <div class="kartu-head">
      <select class="form-select" id="f-kelas" style="max-width:160px" aria-label="Filter kelas"></select>
      <select class="form-select" id="f-penyakit" style="max-width:190px" aria-label="Filter penyakit"></select>
      ${admin ? `<select class="form-select" id="f-pengguna" style="max-width:190px" aria-label="Filter pengguna"></select>
        <input type="date" class="form-control" id="f-dari" style="max-width:160px" aria-label="Dari tanggal">
        <input type="date" class="form-control" id="f-sampai" style="max-width:160px" aria-label="Sampai tanggal">` : ''}
      <span class="ms-auto small text-muted" id="total"></span>
    </div>
    <div id="daftar">${memuat()}</div>
    <div class="p-3 d-flex justify-content-end" id="halaman"></div>
  </div>
  <div class="modal fade" id="modal-detail" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Detail klasifikasi</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body" id="isi-detail"></div></div></div></div>`;

isiSelect($('#f-kelas'), KELAS.map((k) => ({ value: k, label: k })), { kosong: 'Semua kelas' });
isiSelect($('#f-penyakit'), penyakit.map((p) => ({ value: p.id, label: p.nama_penyakit })), { kosong: 'Semua penyakit' });
const ubah = (id, key) => { const el = $(id); if (el) el.onchange = (e) => { state[key] = e.target.value; state.page = 1; muat(); }; };
ubah('#f-kelas', 'kelas'); ubah('#f-penyakit', 'penyakit_id');
if (admin) {
  isiSelect($('#f-pengguna'), pengguna.map((u) => ({ value: u.id, label: u.nama })), { kosong: 'Semua pengguna' });
  ubah('#f-pengguna', 'pengguna_id'); ubah('#f-dari', 'dari'); ubah('#f-sampai', 'sampai');
}
const modal = new bootstrap.Modal($('#modal-detail'));

async function muat() {
  const res = await get('/riwayat' + qs(state));
  $('#total').textContent = `${res.meta.total} riwayat`;
  const ada = res.data.length;
  const difilter = state.kelas || state.penyakit_id || state.pengguna_id || state.dari || state.sampai;
  if (!ada) {
    $('#daftar').innerHTML = kosong(difilter ? 'Tidak ada riwayat yang cocok dengan filter.' : 'Belum ada riwayat klasifikasi.',
      !admin && !difilter ? '<a class="btn btn-primary btn-sm" href="/pengguna/klasifikasi.html">Mulai klasifikasi</a>' : '');
  } else {
    $('#daftar').innerHTML = `
      <div class="table-responsive d-none d-md-block"><table class="table table-hover">
        <thead><tr><th>Waktu</th>${admin ? '<th>Pengguna</th>' : ''}<th>Penyakit</th>${KOLOM_KONDISI.map((k) => `<th>${namaKolom[k]}</th>`).join('')}<th>Aturan</th><th>Prioritas</th><th></th></tr></thead>
        <tbody>${res.data.map((r) => `<tr><td class="text-nowrap">${tanggal(r.waktu)}</td>${admin ? `<td>${esc(r.nama_pengguna)}</td>` : ''}
          <td>${esc(r.nama_penyakit)}</td>${KOLOM_KONDISI.map((k) => `<td>${esc(r[k])}</td>`).join('')}
          <td><small>${esc(r.aturan_teks)}</small></td><td>${badgeKelas(r.kelas_hasil)}</td>
          <td><button class="btn btn-sm btn-light" data-detail="${r.id}" aria-label="Lihat detail"><i class="bi bi-eye"></i></button></td></tr>`).join('')}</tbody></table></div>
      <div class="d-md-none">${res.data.map((r) => `<button class="w-100 text-start btn btn-light border-0 border-bottom rounded-0 p-3" data-detail="${r.id}">
        <div class="d-flex justify-content-between align-items-center"><strong>${esc(r.nama_penyakit)}</strong>${badgeKelas(r.kelas_hasil)}</div>
        <div class="small text-muted">${tanggal(r.waktu)}${admin ? ' · ' + esc(r.nama_pengguna) : ''}</div></button>`).join('')}</div>`;
  }
  paginasi($('#halaman'), res.meta, (p) => { state.page = p; muat(); });
  $$('[data-detail]').forEach((b) => b.onclick = async () => {
    $('#isi-detail').innerHTML = memuat();
    modal.show();
    const { data } = await get(`/riwayat/${b.dataset.detail}`);
    $('#isi-detail').innerHTML = renderHasil(data);
  });
}

await muat();
