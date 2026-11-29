import { guard } from '../auth.js';
import { get, post } from '../api.js';
import { $, $$, esc, gambarPenyakit, tampilkanError, bersihkanError, denganTombol, infoKartu, tutupModal, KOLOM_KONDISI, KREDIT_FOTO } from '../ui.js';

await guard('pengguna', { judul: 'Klasifikasi', menu: 'klasifikasi' });

const [{ data: penyakit }, { data: atribut }, { data: dash }] = await Promise.all([get('/penyakit'), get('/atribut'), get('/dashboard')]);
const atr = Object.fromEntries(atribut.map((a) => [a.kolom, a]));
const sebelumnya = JSON.parse(sessionStorage.getItem('sipis_input') || 'null');
let dipilih = sebelumnya?.penyakit_id ? +sebelumnya.penyakit_id : null;

// Kalkulator bantu: dari angka ke tingkat memakai batas di database (bawah inklusif, atas eksklusif).
const KALKULATOR = {
  curah_hujan: { judul: 'Hitung curah hujan seminggu', isi: `
      <label class="form-label" for="k-hujan">Total curah hujan 7 hari terakhir (mm)</label>
      <input class="form-control" type="number" min="0" step="any" id="k-hujan">
      <div class="form-text">Jumlahkan data curah hujan harian dari penakar hujan atau BMKG selama 7 hari.</div>`,
    hitung: (f) => parseFloat(f.querySelector('#k-hujan').value) },
  luas_terdampak: { judul: 'Hitung luas kebun terdampak', isi: `
      <div class="row g-2"><div class="col-6"><label class="form-label" for="k-luas">Luas kebun</label><input class="form-control" type="number" min="0" step="any" id="k-luas"></div>
      <div class="col-6"><label class="form-label" for="k-gejala">Luas area bergejala</label><input class="form-control" type="number" min="0" step="any" id="k-gejala"></div></div>
      <div class="form-text">Gunakan satuan yang sama (m² atau ha). Hasil = luas bergejala ÷ luas kebun × 100%.</div>`,
    hitung: (f) => { const l = parseFloat(f.querySelector('#k-luas').value); const g = parseFloat(f.querySelector('#k-gejala').value); return l > 0 ? (g / l) * 100 : NaN; } },
  jarak_tanam: { judul: 'Hitung jarak antartanaman', isi: `
      <label class="form-label" for="k-jarak">Jarak rata-rata antarbatang dalam satu baris (m)</label>
      <input class="form-control" type="number" min="0" step="any" id="k-jarak">
      <div class="form-text">Ukur 3–5 pasang tanaman lalu ambil rata-ratanya.</div>`,
    hitung: (f) => parseFloat(f.querySelector('#k-jarak').value) },
};

function tingkatDari(kolom, x) {
  return atr[kolom].nilai.find((n) => (n.batas_bawah === null || x >= n.batas_bawah) && (n.batas_atas === null || x < n.batas_atas));
}

$('#konten').innerHTML = `
  <div class="judul-halaman"><h1>Klasifikasi Prioritas Penanganan</h1>
    <p>Pilih penyakit yang ditemukan dan isi kondisi kebun saat ini untuk mengetahui prioritas penanganannya.</p></div>
  ${dash.model_tersedia ? '' : `<div class="mb-3">${infoKartu('Model belum tersedia. Klasifikasi dapat dilakukan setelah admin membangun pohon keputusan.')}</div>`}
  <form id="form-klasifikasi" novalidate>
    <section class="kartu kartu-body mb-3">
      <div class="d-flex gap-3 align-items-center mb-3"><span class="langkah">1</span>
        <div><h2 class="h5 mb-0">Pilih penyakit</h2><div class="small text-muted">Bandingkan gejala pada daun dengan foto dan keterangan.</div></div></div>
      <input type="hidden" name="penyakit_id" value="${dipilih ?? ''}">
      <div class="row g-3" role="radiogroup" aria-label="Penyakit">${penyakit.map((p) => `
        <div class="col-md-4"><div class="kartu-penyakit pilih-penyakit ${p.id === dipilih ? 'dipilih' : ''}" role="radio" tabindex="0"
          aria-checked="${p.id === dipilih}" data-id="${p.id}">
          ${gambarPenyakit(p)}<span class="centang"><i class="bi bi-check-lg"></i></span>
          <div class="isi"><h3>${esc(p.nama_penyakit)}</h3><div class="latin mb-1">${esc(p.nama_latin || '')}</div>
            <p class="small text-muted mb-0">${esc(p.gejala || p.deskripsi || '')}</p></div></div></div>`).join('')}</div>
      ${KREDIT_FOTO}
    </section>

    <section class="kartu kartu-body mb-3">
      <div class="d-flex gap-3 align-items-center mb-3"><span class="langkah">2</span>
        <div><h2 class="h5 mb-0">Kondisi kebun</h2><div class="small text-muted">Isi sesuai keadaan kebun saat ini.</div></div></div>
      <div class="row g-3">${KOLOM_KONDISI.map((k) => {
        const a = atr[k];
        const nilai = sebelumnya?.[k] ?? '';
        return `<div class="col-md-6">
          <div class="d-flex align-items-baseline"><label class="form-label" for="f-${k}">${esc(a.nama_atribut)}</label>
            ${KALKULATOR[k] ? `<button type="button" class="btn btn-link btn-sm ms-auto p-0" data-kalkulator="${k}"><i class="bi bi-calculator me-1"></i>Bantu hitung</button>` : ''}</div>
          <select class="form-select" id="f-${k}" name="${k}" required aria-describedby="b-${k}"><option value="">— Pilih —</option>
            ${a.nilai.map((n) => `<option value="${esc(n.nilai)}" ${n.nilai === nilai ? 'selected' : ''}>${esc(n.nilai)}</option>`).join('')}</select>
          <div class="form-text" id="b-${k}">${a.nilai.map((n) => n.keterangan ? `<strong>${esc(n.nilai)}</strong>: ${esc(n.keterangan)}` : '').filter(Boolean).join(' · ')}</div>
        </div>`;
      }).join('')}</div>
    </section>

    <div class="d-flex justify-content-end">
      <button class="btn btn-primary btn-lg px-4" type="submit" data-memuat="Memproses…" ${dash.model_tersedia ? '' : 'disabled'}>
        Proses klasifikasi<i class="bi bi-arrow-right ms-2"></i></button>
    </div>
  </form>`;

const form = $('#form-klasifikasi');
function pilih(id) {
  dipilih = id;
  form.penyakit_id.value = id;
  $$('.pilih-penyakit').forEach((el) => {
    const ya = +el.dataset.id === id;
    el.classList.toggle('dipilih', ya);
    el.setAttribute('aria-checked', ya);
  });
}
$$('.pilih-penyakit').forEach((el) => {
  el.onclick = () => pilih(+el.dataset.id);
  el.onkeydown = (e) => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); pilih(+el.dataset.id); } };
});

$$('[data-kalkulator]').forEach((b) => b.onclick = () => bukaKalkulator(b.dataset.kalkulator));

let kalkulatorTerbuka = false;
function bukaKalkulator(kolom) {
  if (kalkulatorTerbuka) return; // cegah dua modal karena klik ganda
  kalkulatorTerbuka = true;
  const k = KALKULATOR[kolom];
  const el = document.createElement('div');
  el.className = 'modal fade';
  el.tabIndex = -1;
  el.innerHTML = `<div class="modal-dialog modal-dialog-centered"><form class="modal-content" novalidate>
    <div class="modal-header"><h5 class="modal-title">${esc(k.judul)}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body">${k.isi}<div class="alert alert-light border mt-3 mb-0 d-none" id="k-hasil" aria-live="polite"></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
      <button type="submit" class="btn btn-primary" disabled>Gunakan hasil</button></div></form></div>`;
  document.body.appendChild(el);
  const m = new bootstrap.Modal(el);
  const f = el.querySelector('form');
  let hasil = null;
  f.oninput = () => {
    const x = k.hitung(f);
    const out = f.querySelector('#k-hasil');
    hasil = Number.isFinite(x) && x >= 0 ? tingkatDari(kolom, x) : null;
    out.classList.toggle('d-none', !Number.isFinite(x));
    out.innerHTML = hasil ? `Hasil: <strong>${x.toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${esc(atr[kolom].satuan || '')}</strong> → tingkat <strong>${esc(hasil.nilai)}</strong>`
      : 'Angka belum valid.';
    f.querySelector('[type=submit]').disabled = !hasil;
  };
  f.onsubmit = (e) => { e.preventDefault(); if (hasil) { form[kolom].value = hasil.nilai; form[kolom].classList.remove('is-invalid'); } tutupModal(el); };
  el.addEventListener('shown.bs.modal', () => f.querySelector('input')?.focus());
  el.addEventListener('hidden.bs.modal', () => { el.remove(); kalkulatorTerbuka = false; });
  m.show();
}

form.onsubmit = async (e) => {
  e.preventDefault();
  bersihkanError(form);
  const data = { penyakit_id: form.penyakit_id.value };
  KOLOM_KONDISI.forEach((k) => { data[k] = form[k].value; });
  const errors = {};
  if (!data.penyakit_id) errors.penyakit_id = 'Penyakit wajib dipilih';
  KOLOM_KONDISI.forEach((k) => { if (!data[k]) errors[k] = `${atr[k].nama_atribut} wajib diisi`; });
  if (Object.keys(errors).length) {
    tampilkanError(form, { message: 'Data kondisi kebun belum lengkap', errors });
    if (errors.penyakit_id) form.querySelector('.alert-form').insertAdjacentHTML('beforeend', '<div class="small">Pilih salah satu penyakit pada langkah 1.</div>');
    form.querySelector('.alert-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }
  await denganTombol(form.querySelector('[type=submit]'), async () => {
    try {
      const { data: hasil } = await post('/klasifikasi', data);
      sessionStorage.setItem('sipis_input', JSON.stringify(data));
      sessionStorage.setItem('sipis_hasil', JSON.stringify(hasil));
      sessionStorage.removeItem('sipis_tersimpan'); // hasil baru, belum disimpan
      location.href = '/pengguna/hasil.html';
    } catch (err) {
      tampilkanError(form, err);
      form.querySelector('.alert-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
};
