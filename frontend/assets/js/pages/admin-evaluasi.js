import { guard } from '../auth.js';
import { get, post } from '../api.js';
import { $, esc, toast, angka, persen, tanggal, memuat, infoKartu, denganTombol, KELAS } from '../ui.js';

await guard('admin', { judul: 'Evaluasi Model', menu: 'evaluasi' });

$('#konten').innerHTML = `
  <div class="judul-halaman"><h1>Evaluasi Model</h1>
    <p>Stratified k-fold cross validation: data dibagi k lipatan dengan perbandingan kelas dipertahankan. Pohon penuh dan pohon pruning diuji pada lipatan yang sama;
    yang akurasi rata-ratanya lebih tinggi menjadi model akhir.</p></div>
  <div class="kartu mb-3"><form class="kartu-body d-flex flex-wrap gap-3 align-items-end" id="form-eval" novalidate>
    <div><label class="form-label" for="k">Jumlah lipatan (k)</label><input class="form-control" type="number" id="k" name="k" value="10" min="2" max="20" style="width:120px"></div>
    <details class="small"><summary class="text-muted mb-2">Pengaturan lanjutan</summary>
      <label class="form-label" for="seed">Seed pengacakan</label><input class="form-control" type="number" id="seed" name="seed" value="42" min="0" style="width:120px">
      <div class="form-text">Seed yang sama menghasilkan pembagian lipatan yang sama.</div></details>
    <button class="btn btn-primary ms-auto" type="submit" data-memuat="Menjalankan evaluasi…"><i class="bi bi-play-fill me-1"></i>Jalankan evaluasi</button>
  </form></div>
  <div id="hasil">${memuat()}</div>`;

async function muat() {
  try {
    render((await get('/evaluasi/terakhir')).data);
  } catch (err) {
    if (err.status === 422) $('#hasil').innerHTML = infoKartu(err.message);
    else throw err;
  }
}

function cm(m) {
  const totKol = KELAS.map((p) => KELAS.reduce((s, a) => s + m[a][p], 0));
  const n = totKol.reduce((a, b) => a + b, 0);
  return `<div class="table-responsive"><table class="cm" aria-label="Confusion matrix">
    <thead><tr><th>Pakar ↓ / Prediksi →</th>${KELAS.map((k) => `<th>${k}</th>`).join('')}<th>Jumlah</th></tr></thead>
    <tbody>${KELAS.map((a) => `<tr><th class="text-start">${a}</th>${KELAS.map((p) => `<td class="${a === p ? 'diag' : ''}">${m[a][p]}</td>`).join('')}
      <td class="total">${KELAS.reduce((s, p) => s + m[a][p], 0)}</td></tr>`).join('')}
      <tr><th class="text-start">Jumlah</th>${totKol.map((t) => `<td class="total">${t}</td>`).join('')}<td class="total">${n}</td></tr></tbody></table></div>`;
}

function grafik(perFold) {
  const W = 640, H = 220, P = 34, n = perFold.length;
  const lebarGrup = (W - P * 2) / n, b = Math.min(18, lebarGrup / 3);
  const y = (v) => H - P - v * (H - P * 2);
  const batang = perFold.map((f, i) => {
    const x = P + i * lebarGrup + lebarGrup / 2;
    return `<rect x="${x - b - 1}" y="${y(f.akurasi_penuh)}" width="${b}" height="${H - P - y(f.akurasi_penuh)}" fill="#90A4AE" rx="3"><title>Fold ${f.fold} penuh ${persen(f.akurasi_penuh)}</title></rect>
      <rect x="${x + 1}" y="${y(f.akurasi_pruning)}" width="${b}" height="${H - P - y(f.akurasi_pruning)}" fill="#2E7D32" rx="3"><title>Fold ${f.fold} pruning ${persen(f.akurasi_pruning)}</title></rect>
      <text x="${x}" y="${H - P + 16}" text-anchor="middle" font-size="11" fill="#5B6B5C">${f.fold}</text>`;
  }).join('');
  const sumbu = [0, 0.25, 0.5, 0.75, 1].map((v) => `<line x1="${P}" x2="${W - P}" y1="${y(v)}" y2="${y(v)}" stroke="#E6ECE6"/>
    <text x="${P - 6}" y="${y(v) + 4}" text-anchor="end" font-size="10.5" fill="#5B6B5C">${v * 100}%</text>`).join('');
  return `<svg viewBox="0 0 ${W} ${H}" width="100%" role="img" aria-label="Akurasi per lipatan" font-family="Segoe UI, sans-serif">${sumbu}${batang}
    <text x="${W / 2}" y="${H - 2}" text-anchor="middle" font-size="11" fill="#5B6B5C">Lipatan (fold)</text></svg>
    <div class="pohon-legenda justify-content-center"><span><i class="kotak" style="background:#90A4AE"></i>Pohon penuh</span><span><i class="kotak" style="background:#2E7D32"></i>Pohon pruning</span></div>`;
}

function render(e) {
  const pilih = e.jenis_terpilih;
  const pk = e.per_kelas;
  const kolom = (jenis) => `
    <div class="col-md-6"><div class="kartu kartu-body h-100 ${jenis === pilih ? 'border border-2 border-success' : ''}">
      <div class="d-flex align-items-center mb-2"><h3 class="h6 mb-0 text-capitalize">Pohon ${jenis}</h3>
        ${jenis === pilih ? '<span class="badge text-bg-success ms-auto">Model akhir</span>' : ''}</div>
      <div class="display-6 fw-bold">${persen(e['akurasi_' + jenis])}</div>
      <div class="text-muted small">Akurasi rata-rata ± simpangan baku ${persen(e['std_' + jenis])}</div>
      <div class="small mt-2">Precision ${persen(pk[jenis].precision_macro)} · Recall ${persen(pk[jenis].recall_macro)} · ${pk[jenis].jumlah_simpul} simpul</div>
    </div></div>`;

  $('#hasil').innerHTML = `
    <div class="d-flex flex-wrap gap-2 small text-muted mb-3"><span>Dijalankan ${tanggal(e.dibuat_pada)}</span>·<span>${e.jumlah_data} data</span>·<span>${e.k}-fold</span>·<span>seed ${e.seed}</span></div>
    <div class="row g-3 mb-3">${kolom('penuh')}${kolom('pruning')}</div>
    <div class="alert alert-success"><i class="bi bi-check2-circle me-1"></i>Model akhir: <strong>pohon ${esc(pilih)}</strong>. ${esc(pk.alasan)}. Model ini dibangun dari seluruh data latih dan dipakai untuk klasifikasi.</div>
    <div class="row g-3">
      <div class="col-lg-6"><div class="kartu h-100"><div class="kartu-head"><h2 class="kartu-judul">Confusion matrix (gabungan semua lipatan)</h2>
        <select class="form-select form-select-sm ms-auto" id="jenis-cm" style="max-width:150px" aria-label="Jenis pohon">
          <option value="pruning" ${pilih === 'pruning' ? 'selected' : ''}>Pohon pruning</option><option value="penuh" ${pilih === 'penuh' ? 'selected' : ''}>Pohon penuh</option></select></div>
        <div class="kartu-body" id="wadah-cm"></div></div></div>
      <div class="col-lg-6"><div class="kartu h-100"><div class="kartu-head"><h2 class="kartu-judul">Precision & recall per kelas</h2></div>
        <div class="kartu-body" id="wadah-pr"></div></div></div>
      <div class="col-12"><div class="kartu"><div class="kartu-head"><h2 class="kartu-judul">Akurasi per lipatan</h2></div>
        <div class="kartu-body">${grafik(e.per_fold)}
          <div class="table-responsive mt-3"><table class="table table-sm">
          <thead><tr><th>Fold</th><th class="angka">Data latih</th><th class="angka">Data uji</th><th class="angka">Akurasi penuh</th><th class="angka">Akurasi pruning</th></tr></thead>
          <tbody>${e.per_fold.map((f) => `<tr><td>${f.fold}</td><td class="angka">${f.n_latih}</td><td class="angka">${f.n_uji}</td>
            <td class="angka">${persen(f.akurasi_penuh)}</td><td class="angka">${persen(f.akurasi_pruning)}</td></tr>`).join('')}
            <tr class="fw-semibold"><td>Rata-rata</td><td></td><td></td><td class="angka">${persen(e.akurasi_penuh)}</td><td class="angka">${persen(e.akurasi_pruning)}</td></tr>
            <tr class="text-muted"><td>Simpangan baku</td><td></td><td></td><td class="angka">${persen(e.std_penuh)}</td><td class="angka">${persen(e.std_pruning)}</td></tr></tbody></table></div>
        </div></div></div>
    </div>
    <p class="small text-muted mt-3">Kelas ditetapkan pakar, sehingga nilai ini menunjukkan kesesuaian model dengan penilaian pakar, bukan kebenaran mutlak di lapangan.</p>`;

  const tampilJenis = (j) => {
    $('#wadah-cm').innerHTML = cm(e.confusion[j]) + `<div class="small text-muted mt-2">Akurasi gabungan ${persen(pk[j].akurasi_gabung)}</div>`;
    $('#wadah-pr').innerHTML = `<div class="table-responsive"><table class="table table-sm">
      <thead><tr><th>Kelas</th><th class="angka">TP</th><th class="angka">FP</th><th class="angka">FN</th><th class="angka">Precision</th><th class="angka">Recall</th></tr></thead>
      <tbody>${KELAS.map((k) => { const r = pk[j].per_kelas[k]; return `<tr><td>${k}</td><td class="angka">${r.tp}</td><td class="angka">${r.fp}</td><td class="angka">${r.fn}</td>
        <td class="angka">${persen(r.precision)}</td><td class="angka">${persen(r.recall)}</td></tr>${r.catatan ? `<tr><td colspan="6" class="small text-muted">${esc(r.catatan)}</td></tr>` : ''}`; }).join('')}
        <tr class="fw-semibold"><td>Rata-rata</td><td></td><td></td><td></td><td class="angka">${persen(pk[j].precision_macro)}</td><td class="angka">${persen(pk[j].recall_macro)}</td></tr></tbody></table></div>`;
  };
  tampilJenis(pilih);
  $('#jenis-cm').onchange = (ev) => tampilJenis(ev.target.value);
}

$('#form-eval').onsubmit = async (ev) => {
  ev.preventDefault();
  const btn = ev.currentTarget.querySelector('[type=submit]');
  await denganTombol(btn, async () => {
    try {
      const { data } = await post('/evaluasi/jalankan', { k: +$('#k').value || 10, seed: +$('#seed').value || 0 });
      render(data);
      toast('Evaluasi selesai');
    } catch (err) {
      if (err.status === 422) $('#hasil').innerHTML = infoKartu(err.message, 'bi-exclamation-triangle');
      else toast(err.message, 'danger');
    }
  });
};

await muat();
