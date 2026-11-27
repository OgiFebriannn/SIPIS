import { guard } from '../auth.js';
import { get, post, put, del } from '../api.js';
import { modalForm } from '../modal-form.js';
import { $, $$, esc, toast, konfirmasi, badgeKelas, badgeKategori, memuat, KELAS, KATEGORI, INFO_KELAS } from '../ui.js';

await guard('admin', { judul: 'Rekomendasi', menu: 'rekomendasi' });

const { data: penyakit } = await get('/penyakit');
let aktif = +(new URLSearchParams(location.search).get('penyakit') || penyakit[0]?.id || 0);
let rek = [];

$('#konten').innerHTML = `
  <div class="judul-halaman"><h1>Rekomendasi Tindakan</h1>
    <p>Tindakan yang ditampilkan kepada pengguna untuk setiap penyakit pada setiap kelas prioritas. Urutan menentukan langkah yang dikerjakan lebih dulu.</p></div>
  <ul class="nav nav-pills mb-3 gap-2" id="tab-penyakit" role="tablist">${penyakit.map((p) =>
    `<li class="nav-item"><button class="nav-link ${p.id === aktif ? 'active' : ''}" data-p="${p.id}">${esc(p.nama_penyakit)}</button></li>`).join('')}</ul>
  <div class="row g-3" id="kolom">${memuat()}</div>`;

$$('[data-p]').forEach((b) => b.onclick = () => {
  aktif = +b.dataset.p;
  $$('[data-p]').forEach((x) => x.classList.toggle('active', x === b));
  history.replaceState(null, '', `?penyakit=${aktif}`);
  render();
});

async function muat() {
  ({ data: rek } = await get('/rekomendasi'));
  render();
}

function render() {
  $('#kolom').innerHTML = KELAS.map((k) => {
    const daftar = rek.filter((r) => r.penyakit_id === aktif && r.kelas_prioritas === k);
    return `<div class="col-lg-4"><div class="kartu h-100">
      <div class="kartu-head">${badgeKelas(k)}<span class="small text-muted">${INFO_KELAS[k].tindakan}</span>
        <button class="btn btn-sm btn-outline-primary ms-auto" data-tambah="${k}" aria-label="Tambah rekomendasi ${k}"><i class="bi bi-plus-lg"></i></button></div>
      <div class="kartu-body">${daftar.length ? `<ol class="rek-list">${daftar.map((r, i) => `
        <li><span class="rek-no">${i + 1}</span><div class="flex-grow-1">${badgeKategori(r.kategori)}<div class="small mt-1">${esc(r.tindakan)}</div>
          <div class="d-flex gap-1 mt-2">
            <button class="btn btn-sm btn-light" data-naik="${r.id}" ${i === 0 ? 'disabled' : ''} aria-label="Naikkan"><i class="bi bi-arrow-up"></i></button>
            <button class="btn btn-sm btn-light" data-turun="${r.id}" ${i === daftar.length - 1 ? 'disabled' : ''} aria-label="Turunkan"><i class="bi bi-arrow-down"></i></button>
            <button class="btn btn-sm btn-light ms-auto" data-ubah="${r.id}" aria-label="Ubah"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-light text-danger" data-hapus="${r.id}" aria-label="Hapus"><i class="bi bi-trash"></i></button>
          </div></div></li>`).join('')}</ol>`
        : `<div class="text-center text-muted py-4 small"><i class="bi bi-exclamation-circle d-block fs-3 mb-1"></i>Belum ada rekomendasi untuk kelas ini.</div>`}
      </div></div></div>`;
  }).join('');
  $$('[data-tambah]').forEach((b) => b.onclick = () => form(null, b.dataset.tambah));
  $$('[data-ubah]').forEach((b) => b.onclick = () => form(rek.find((r) => r.id === +b.dataset.ubah)));
  $$('[data-hapus]').forEach((b) => b.onclick = () => hapus(+b.dataset.hapus));
  $$('[data-naik]').forEach((b) => b.onclick = () => geser(+b.dataset.naik, -1));
  $$('[data-turun]').forEach((b) => b.onclick = () => geser(+b.dataset.turun, 1));
}

function form(r, kelas) {
  modalForm({
    judul: r ? 'Ubah rekomendasi' : 'Tambah rekomendasi',
    isi: `
      <input type="hidden" name="penyakit_id" value="${r?.penyakit_id ?? aktif}">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="f-kelas">Kelas prioritas</label>
          <select class="form-select" id="f-kelas" name="kelas_prioritas" required>${KELAS.map((k) =>
            `<option ${k === (r?.kelas_prioritas ?? kelas) ? 'selected' : ''}>${k}</option>`).join('')}</select></div>
        <div class="col-md-6"><label class="form-label" for="f-kat">Kategori</label>
          <select class="form-select" id="f-kat" name="kategori" required><option value="">— Pilih —</option>${Object.entries(KATEGORI).map(([v, l]) =>
            `<option value="${v}" ${v === r?.kategori ? 'selected' : ''}>${l}</option>`).join('')}</select></div>
        <div class="col-12"><label class="form-label" for="f-tindakan">Tindakan</label>
          <textarea class="form-control" id="f-tindakan" name="tindakan" rows="4" required>${esc(r?.tindakan)}</textarea>
          <div class="form-text">Tulis dengan kalimat perintah yang jelas, misalnya "Pangkas daun bergejala lalu musnahkan".</div></div>
      </div>`,
    onSimpan: async (d) => {
      if (r) await put(`/rekomendasi/${r.id}`, { ...d, urutan: r.urutan });
      else await post('/rekomendasi', d);
      toast('Rekomendasi disimpan');
      await muat();
    },
  });
}

async function hapus(id) {
  if (!await konfirmasi({ judul: 'Hapus rekomendasi', pesan: 'Hapus rekomendasi ini?', tombol: 'Hapus', bahaya: true })) return;
  await del(`/rekomendasi/${id}`);
  toast('Rekomendasi dihapus');
  await muat();
}

async function geser(id, arah) {
  const r = rek.find((x) => x.id === id);
  const daftar = rek.filter((x) => x.penyakit_id === r.penyakit_id && x.kelas_prioritas === r.kelas_prioritas);
  const i = daftar.indexOf(r);
  const lain = daftar[i + arah];
  if (!lain) return;
  // Normalisasi urutan 1..n lalu tukar dua posisi.
  const urut = daftar.map((x, idx) => ({ x, u: idx + 1 }));
  urut[i].u = i + arah + 1;
  urut[i + arah].u = i + 1;
  try {
    await Promise.all(urut.filter(({ x, u }) => x.urutan !== u).map(({ x, u }) =>
      put(`/rekomendasi/${x.id}`, { penyakit_id: x.penyakit_id, kelas_prioritas: x.kelas_prioritas, kategori: x.kategori, tindakan: x.tindakan, urutan: u })));
  } catch (err) { toast(err.message, 'danger'); }
  await muat();
}

await muat();
