import { guard } from '../auth.js';
import { get, post, put, del, qs } from '../api.js';
import { modalForm } from '../modal-form.js';
import { $, $$, esc, toast, konfirmasi, badgeKelas, memuat, kosong, paginasi, isiSelect, KELAS, KOLOM_KONDISI } from '../ui.js';

await guard('admin', { judul: 'Data Latih', menu: 'data-latih' });

const [{ data: atribut }, { data: penyakit }] = await Promise.all([get('/atribut'), get('/penyakit')]);
const atr = Object.fromEntries(atribut.map((a) => [a.kolom, a]));
const state = { q: '', kelas: '', penyakit_id: '', page: 1, per_page: 20 };
let baris = [];

$('#konten').innerHTML = `
  <div class="d-flex flex-wrap gap-3 align-items-end judul-halaman">
    <div><h1>Data Latih</h1><p>Kasus kondisi kebun yang sudah dinilai pakar. Pakar hanya memberi label kelas; aturan dibentuk oleh C4.5.</p></div>
    <div class="ms-auto d-flex gap-2 flex-wrap">
      <button class="btn btn-outline-primary" id="ilustrasi"><i class="bi bi-journal-arrow-down me-1"></i>Muat data ilustrasi</button>
      <button class="btn btn-primary" id="tambah"><i class="bi bi-plus-lg me-1"></i>Tambah data</button>
    </div>
  </div>
  <div class="row g-3 mb-3" id="ringkasan"></div>
  <div class="kartu">
    <div class="kartu-head">
      <div class="input-group" style="max-width:280px"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input class="form-control" id="cari" placeholder="Cari…" aria-label="Cari data latih"></div>
      <select class="form-select" id="f-kelas" style="max-width:170px" aria-label="Filter kelas"></select>
      <select class="form-select" id="f-penyakit" style="max-width:200px" aria-label="Filter penyakit"></select>
      <span class="ms-auto small text-muted" id="total"></span>
    </div>
    <div id="tabel">${memuat()}</div>
    <div class="p-3 d-flex justify-content-end" id="halaman"></div>
  </div>`;

isiSelect($('#f-kelas'), KELAS.map((k) => ({ value: k, label: k })), { kosong: 'Semua kelas' });
isiSelect($('#f-penyakit'), penyakit.map((p) => ({ value: p.id, label: p.nama_penyakit })), { kosong: 'Semua penyakit' });

let tunda;
$('#cari').oninput = (e) => { clearTimeout(tunda); tunda = setTimeout(() => { state.q = e.target.value; state.page = 1; muat(); }, 300); };
$('#f-kelas').onchange = (e) => { state.kelas = e.target.value; state.page = 1; muat(); };
$('#f-penyakit').onchange = (e) => { state.penyakit_id = e.target.value; state.page = 1; muat(); };

async function muat() {
  const res = await get('/data-latih' + qs(state));
  baris = res.data;
  const pk = res.meta.per_kelas;
  const semua = pk.Tinggi + pk.Sedang + pk.Rendah;
  $('#ringkasan').innerHTML = [['Semua', semua, 'bi-collection', 'hijau'], ...KELAS.map((k) => [k, pk[k], null, k])].map(([l, n, ikon, w]) => `
    <div class="col-6 col-md-3"><div class="kartu kartu-body py-3 d-flex align-items-center justify-content-between">
      ${ikon ? `<span class="fw-semibold"><i class="bi ${ikon} me-1 text-success"></i>${l}</span>` : badgeKelas(l)}<span class="fs-4 fw-bold">${n}</span></div></div>`).join('');
  $('#total').textContent = `${res.meta.total} data`;
  $('#tabel').innerHTML = baris.length ? `<div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>No</th><th>A5 Penyakit</th>${KOLOM_KONDISI.map((k) => `<th>${esc(atr[k].kode)} ${esc(atr[k].nama_atribut)}</th>`).join('')}
      <th>Kelas</th><th title="Diisi otomatis saat evaluasi">Fold</th><th>Sumber</th><th></th></tr></thead>
    <tbody>${baris.map((r, i) => `<tr>
      <td>${(state.page - 1) * state.per_page + i + 1}</td><td>${esc(r.nama_penyakit)}</td>
      ${KOLOM_KONDISI.map((k) => `<td>${esc(r[k])}</td>`).join('')}
      <td>${badgeKelas(r.kelas_prioritas)}</td><td>${r.fold ?? '<span class="text-muted">–</span>'}</td>
      <td><span class="badge text-bg-light">${esc(r.sumber)}</span></td>
      <td class="text-end text-nowrap"><button class="btn btn-sm btn-light" data-ubah="${r.id}" aria-label="Ubah data"><i class="bi bi-pencil"></i></button>
        <button class="btn btn-sm btn-light text-danger" data-hapus="${r.id}" aria-label="Hapus data"><i class="bi bi-trash"></i></button></td></tr>`).join('')}
    </tbody></table></div>` : kosong(state.q || state.kelas || state.penyakit_id ? 'Tidak ada data yang cocok dengan filter.' : 'Belum ada data latih.',
      state.q || state.kelas || state.penyakit_id ? '' : '<button class="btn btn-primary btn-sm" onclick="document.getElementById(\'tambah\').click()">Tambah data</button>');
  paginasi($('#halaman'), res.meta, (p) => { state.page = p; muat(); });
  $$('[data-ubah]').forEach((b) => b.onclick = () => form(baris.find((r) => r.id === +b.dataset.ubah)));
  $$('[data-hapus]').forEach((b) => b.onclick = () => hapus(+b.dataset.hapus));
}

function selectAtribut(kolom, nilai) {
  const a = atr[kolom];
  return `<div class="col-md-6"><label class="form-label" for="f-${kolom}">${esc(a.kode)} · ${esc(a.nama_atribut)}</label>
    <select class="form-select" id="f-${kolom}" name="${kolom}" required><option value="">— Pilih —</option>
    ${a.nilai.map((n) => `<option value="${esc(n.nilai)}" ${n.nilai === nilai ? 'selected' : ''}>${esc(n.nilai)}${n.keterangan ? ` (${esc(n.keterangan)})` : ''}</option>`).join('')}</select></div>`;
}

function form(r = null) {
  modalForm({
    judul: r ? 'Ubah data latih' : 'Tambah data latih',
    besar: true,
    isi: `<div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="f-penyakit_id">A5 · Penyakit</label>
        <select class="form-select" id="f-penyakit_id" name="penyakit_id" required><option value="">— Pilih —</option>
        ${penyakit.map((p) => `<option value="${p.id}" ${p.id === r?.penyakit_id ? 'selected' : ''}>${esc(p.nama_penyakit)}</option>`).join('')}</select></div>
      ${KOLOM_KONDISI.map((k) => selectAtribut(k, r?.[k])).join('')}
      <div class="col-md-6"><label class="form-label" for="f-kelas_prioritas">Kelas prioritas (penilaian pakar)</label>
        <select class="form-select" id="f-kelas_prioritas" name="kelas_prioritas" required><option value="">— Pilih —</option>
        ${KELAS.map((k) => `<option ${k === r?.kelas_prioritas ? 'selected' : ''}>${k}</option>`).join('')}</select></div>
      <div class="col-12"><label class="form-label" for="f-catatan">Catatan</label>
        <input class="form-control" id="f-catatan" name="catatan" maxlength="255" value="${esc(r?.catatan || '')}"></div></div>`,
    onSimpan: async (d) => {
      if (r) await put(`/data-latih/${r.id}`, d); else await post('/data-latih', d);
      toast(r ? 'Data latih diperbarui' : 'Data latih ditambahkan');
      await muat();
    },
  });
}

async function hapus(id) {
  if (!await konfirmasi({ judul: 'Hapus data latih', pesan: 'Hapus data latih ini? Bangun ulang pohon setelah data berubah.', tombol: 'Hapus', bahaya: true })) return;
  await del(`/data-latih/${id}`);
  toast('Data latih dihapus');
  await muat();
}

$('#tambah').onclick = () => form();
$('#ilustrasi').onclick = async () => {
  const ok = await konfirmasi({
    judul: 'Muat data ilustrasi',
    pesan: 'SELURUH data latih saat ini akan dihapus dan diganti 14 data ilustrasi Tabel 2.4 (untuk pengujian perbandingan dengan perhitungan manual). Lanjutkan?',
    tombol: 'Ganti data latih', bahaya: true,
  });
  if (!ok) return;
  try {
    const { data } = await post('/data-latih/ilustrasi', { konfirmasi: true });
    toast(`${data.jumlah} data ilustrasi dimuat. Bangun ulang pohon di menu Pohon Keputusan.`, 'info');
    state.page = 1;
    await muat();
  } catch (err) { toast(err.message, 'danger'); }
};

await muat();
