import { guard } from '../auth.js';
import { get, post, qs } from '../api.js';
import { gambarPohon, legendaPohon } from '../tree-svg.js';
import { $, $$, esc, toast, konfirmasi, badgeKelas, angka, persen, tanggal, memuat, infoKartu, denganTombol, KELAS } from '../ui.js';

await guard('admin', { judul: 'Pohon Keputusan', menu: 'model' });

$('#konten').innerHTML = `
  <div class="d-flex flex-wrap gap-3 align-items-end judul-halaman">
    <div><h1>Pohon Keputusan C4.5</h1><p>Pohon dibangun dari seluruh data latih: pemilihan atribut dengan gain ratio, minimal 2 data per cabang (m = 2),
      lalu pessimistic error pruning dengan CF 25%.</p></div>
    <button class="btn btn-primary ms-auto" id="bangun" data-memuat="Membangun pohon…"><i class="bi bi-hammer me-1"></i>Bangun pohon</button>
  </div>
  <div id="pesan"></div>
  <div id="isi">${memuat()}</div>`;

let dataModel = null;
let pakaiPenuh = true;

async function muat() {
  try {
    ({ data: dataModel } = await get('/model/aktif'));
    render();
  } catch (err) {
    if (err.status === 422) $('#isi').innerHTML = infoKartu(err.message);
    else throw err;
  }
}

function render() {
  const { model: m, aturan, perhitungan } = dataModel;
  $('#isi').innerHTML = `
    <div class="row g-3 mb-3">
      ${[['Jenis model aktif', `<span class="text-capitalize">${esc(m.jenis)}</span>`], ['Dibangun', tanggal(m.dibuat_pada)],
         ['Data latih', m.jumlah_data], ['Simpul / daun', `${m.jumlah_simpul} / ${m.jumlah_daun}`], ['Akurasi data latih', persen(m.akurasi_latih)]]
        .map(([l, v]) => `<div class="col-6 col-md"><div class="kartu kartu-body py-3"><div class="small text-muted">${l}</div><div class="fs-5 fw-bold">${v}</div></div></div>`).join('')}
    </div>
    <p class="small text-muted">Akurasi pada data latih bukan ukuran kinerja model. Kinerja diukur dengan cross validation di menu <a href="/admin/evaluasi.html">Evaluasi Model</a>.</p>
    <ul class="nav nav-tabs mb-0" role="tablist">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-pohon" type="button" role="tab">Pohon</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-aturan" type="button" role="tab">Aturan IF–THEN (${aturan.length})</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-hitung" type="button" role="tab">Perhitungan</button></li>
    </ul>
    <div class="tab-content kartu" style="border-top-left-radius:0">
      <div class="tab-pane fade show active kartu-body" id="tab-pohon" role="tabpanel">
        <div class="d-flex flex-wrap gap-3 align-items-center mb-3">
          <div id="legenda"></div>
          ${dataModel.pohon_penuh ? `<div class="form-check form-switch ms-auto"><input class="form-check-input" type="checkbox" id="tampil-penuh" ${pakaiPenuh ? 'checked' : ''}>
            <label class="form-check-label" for="tampil-penuh">Tampilkan bagian yang dipangkas</label></div>` : ''}
        </div>
        <div class="pohon-wadah" id="pohon"></div>
        <p class="small text-muted mt-2 mb-0">Arahkan kursor ke simpul untuk melihat entropy, distribusi kelas, dan gain ratio. Geser untuk pohon yang lebar.</p>
      </div>
      <div class="tab-pane fade" id="tab-aturan" role="tabpanel">
        <div class="kartu-head">
          <select class="form-select" id="filter-kelas" style="max-width:180px" aria-label="Filter kelas"><option value="">Semua kelas</option>${KELAS.map((k) => `<option>${k}</option>`).join('')}</select>
          <button class="btn btn-light" id="refresh"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
          <a class="btn btn-outline-primary ms-auto" href="/api/model/aturan/export"><i class="bi bi-download me-1"></i>Export CSV</a>
        </div>
        <div id="tabel-aturan"></div>
        <div class="kartu-body small text-muted border-top">${Object.entries(dataModel.atribut).map(([k, n]) => `<span class="kode-atribut">${k}</span> ${esc(n)}`).join(' &nbsp;·&nbsp; ')}</div>
      </div>
      <div class="tab-pane fade kartu-body" id="tab-hitung" role="tabpanel">${renderPerhitungan(perhitungan)}</div>
    </div>`;

  gambar();
  renderAturan(aturan);
  $('#tampil-penuh')?.addEventListener('change', (e) => { pakaiPenuh = e.target.checked; gambar(); });
  const muatAturan = async () => renderAturan((await get('/model/aturan' + qs({ kelas: $('#filter-kelas').value }))).data);
  $('#filter-kelas').onchange = muatAturan;
  $('#refresh').onclick = muatAturan;
}

function gambar() {
  const penuh = pakaiPenuh ? dataModel.pohon_penuh : null;
  gambarPohon($('#pohon'), dataModel.pohon, penuh, dataModel);
  $('#legenda').innerHTML = legendaPohon(!!penuh);
}

function renderAturan(aturan) {
  $('#tabel-aturan').innerHTML = aturan.length ? `<div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Aturan</th><th>Kondisi</th><th>Kelas prioritas</th><th class="angka">Jumlah data</th><th class="angka">Salah</th></tr></thead>
    <tbody>${aturan.map((a) => `<tr><td class="fw-bold">${esc(a.no_aturan)}</td><td>${esc(a.kondisi_teks)}</td><td>${badgeKelas(a.kelas_prioritas)}</td>
      <td class="angka">${a.jumlah_data}</td><td class="angka">${a.jumlah_salah}</td></tr>`).join('')}</tbody></table></div>`
    : '<div class="kosong">Tidak ada aturan untuk kelas ini.</div>';
}

function renderPerhitungan(p) {
  if (!p?.simpul) return infoKartu('Data perhitungan tidak tersedia.');
  const jalur = (j) => j.length ? j.map((x) => `${x.kode} = ${x.nilai}`).join(' DAN ') : 'Simpul akar';
  const dist = (d) => `${d.Tinggi} / ${d.Sedang} / ${d.Rendah}`;
  let html = `<p class="small text-muted">Parameter: m = ${p.parameter.m}, CF = ${angka(p.parameter.cf * 100, 0)}%, z = ${angka(p.parameter.z, 2)}.
    Angka ditampilkan 4 desimal; perhitungan memakai presisi penuh.</p>`;
  p.simpul.forEach((s) => {
    html += `<div class="border rounded-3 p-3 mb-3">
      <h3 class="h6 mb-1">${esc(jalur(s.jalur))}</h3>
      <div class="small text-muted mb-2">n = ${s.n} (Tinggi / Sedang / Rendah = ${dist(s.distribusi)}) · Entropy = <strong>${angka(s.entropy)}</strong></div>
      <div class="table-responsive"><table class="table table-sm mb-2">
        <thead><tr><th>Atribut</th><th>Nilai</th><th class="angka">Jumlah</th><th class="angka">Tinggi</th><th class="angka">Sedang</th><th class="angka">Rendah</th><th class="angka">Entropy</th></tr></thead>
        <tbody>${s.atribut.flatMap((a) => a.per_nilai.map((v, i) => `<tr>${i === 0 ? `<td rowspan="${a.per_nilai.length}" class="fw-semibold">${esc(a.kode)}</td>` : ''}
          <td>${esc(v.nilai)}</td><td class="angka">${v.n}</td><td class="angka">${v.distribusi.Tinggi}</td><td class="angka">${v.distribusi.Sedang}</td>
          <td class="angka">${v.distribusi.Rendah}</td><td class="angka">${angka(v.entropy)}</td></tr>`)).join('')}</tbody></table></div>
      <div class="table-responsive"><table class="table table-sm mb-2">
        <thead><tr><th>Atribut</th><th class="angka">Gain</th><th class="angka">SplitInfo</th><th class="angka">GainRatio</th><th>Pemisahan sah</th></tr></thead>
        <tbody>${s.atribut.map((a) => `<tr class="${a.kode === s.terpilih ? 'terpilih' : ''} ${a.pemisahan_sah ? '' : 'tidak-sah'}">
          <td>${esc(a.kode)} ${esc(a.nama)}</td><td class="angka">${angka(a.gain)}</td><td class="angka">${angka(a.split_info)}</td>
          <td class="angka">${angka(a.gain_ratio)}</td><td>${a.pemisahan_sah ? 'Ya' : 'Tidak (kurang dari 2 cabang berisi ≥ m data)'}</td></tr>`).join('')}</tbody></table></div>
      <div class="small">Rata-rata gain = ${angka(s.rata_rata_gain)}. ${s.terpilih ? `<strong>${esc(s.terpilih)}</strong> dipilih — ` : ''}${esc(s.alasan)}.</div>
    </div>`;
  });
  if (p.pruning?.length) {
    html += `<h3 class="h6 mt-4">Pessimistic error pruning</h3>`;
    p.pruning.forEach((c) => {
      html += `<div class="border rounded-3 p-3 mb-3"><div class="fw-semibold mb-2">Subpohon ${esc(c.atribut)} pada ${esc(c.jalur)}</div>
        <div class="table-responsive"><table class="table table-sm mb-2">
        <thead><tr><th>Simpul</th><th class="angka">N</th><th class="angka">E</th><th class="angka">U(N,E)</th><th class="angka">E + U</th></tr></thead>
        <tbody>${c.daun.map((d) => `<tr><td>Daun ${esc(d.simpul)} (${esc(d.kelas)})</td><td class="angka">${d.N}</td><td class="angka">${d.E}</td>
          <td class="angka">${angka(d.U, 2)}</td><td class="angka">${angka(d.total, 2)}</td></tr>`).join('')}
          <tr class="fw-semibold"><td>Estimasi subpohon (jumlah)</td><td></td><td></td><td></td><td class="angka">${angka(c.subpohon, 2)}</td></tr>
          <tr class="${c.dipangkas ? 'terpilih' : ''}"><td>Diganti satu daun ${esc(c.ganti_daun.kelas)}</td><td class="angka">${c.ganti_daun.N}</td><td class="angka">${c.ganti_daun.E}</td>
          <td class="angka">${angka(c.ganti_daun.U, 2)}</td><td class="angka">${angka(c.ganti_daun.total, 2)}</td></tr></tbody></table></div>
        <div class="small">${c.dipangkas
          ? `<span class="text-danger fw-semibold">Dipangkas</span>: ${angka(c.ganti_daun.total, 2)} ≤ ${angka(c.subpohon, 2)}, subpohon diganti daun ${esc(c.ganti_daun.kelas)}.`
          : `<span class="text-success fw-semibold">Dipertahankan</span>: ${angka(c.ganti_daun.total, 2)} > ${angka(c.subpohon, 2)}.`}</div></div>`;
    });
  }
  return html;
}

$('#bangun').onclick = async (e) => {
  const btn = e.currentTarget;
  const ok = await konfirmasi({ judul: 'Bangun pohon', pesan: 'Bangun ulang pohon keputusan dari seluruh data latih saat ini? Model pruning akan menjadi model aktif.', tombol: 'Bangun pohon' });
  if (!ok) return;
  await denganTombol(btn, async () => {
    try {
      const { data } = await post('/model/bangun');
      dataModel = data;
      render();
      $('#pesan').innerHTML = data.info ? `<div class="alert alert-info">${esc(data.info)}</div>` : '';
      toast(`Pohon dibangun: ${data.model.jumlah_simpul} simpul, ${data.aturan.length} aturan`);
    } catch (err) {
      $('#pesan').innerHTML = `<div class="alert alert-${err.status === 422 ? 'warning' : 'danger'}">${esc(err.message)}</div>`;
    }
  });
};

await muat();
