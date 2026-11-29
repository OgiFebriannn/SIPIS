// Utilitas tampilan bersama.

const ESC = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
export const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ESC[c]);
export const $ = (sel, root = document) => root.querySelector(sel);
export const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

export const KELAS = ['Tinggi', 'Sedang', 'Rendah'];
export const INFO_KELAS = {
  Tinggi: { ikon: 'bi-exclamation-octagon-fill', tindakan: 'Penanganan segera', ket: 'Serangan meluas dan kondisi kebun mendukung penyebaran' },
  Sedang: { ikon: 'bi-clock-fill', tindakan: 'Penanganan terjadwal', ket: 'Serangan terbatas yang perlu dikendalikan' },
  Rendah: { ikon: 'bi-eye-fill', tindakan: 'Pemantauan rutin', ket: 'Serangan ringan dan terbatas pada sebagian kecil tanaman' },
};
export const KATEGORI = {
  sanitasi: 'Sanitasi', kultur_teknis: 'Kultur teknis', hayati: 'Pengendalian hayati',
  kimia: 'Pengendalian kimia', terpadu: 'Pengendalian terpadu', pemantauan: 'Pemantauan',
};
export const KOLOM_KONDISI = ['curah_hujan', 'luas_terdampak', 'jarak_tanam', 'fase_pertumbuhan'];

export function badgeKelas(kelas) {
  const i = INFO_KELAS[kelas];
  if (!i) return '<span class="text-muted">-</span>';
  return `<span class="badge-kelas ${kelas.toLowerCase()}"><i class="bi ${i.ikon}"></i>${esc(kelas)}</span>`;
}

export const badgeKategori = (k) => `<span class="badge-kategori">${esc(KATEGORI[k] || k)}</span>`;

export const angka = (x, d = 4) => (x === null || x === undefined || Number.isNaN(+x)) ? '-' :
  Number(x).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
export const persen = (x, d = 2) => (x === null || x === undefined) ? '-' : angka(x * 100, d) + '%';

export function tanggal(s, jam = true) {
  if (!s) return '-';
  const d = new Date(String(s).replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return esc(s);
  return d.toLocaleString('id-ID', jam
    ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
    : { day: '2-digit', month: 'long', year: 'numeric' });
}

export const inisial = (nama) => esc((nama || '?').replace(/[^\p{L}\s]/gu, '').trim().split(/\s+/).slice(0, 2).map((w) => w[0] || '').join('').toUpperCase() || '?');

// ---------- Toast
export function toast(pesan, jenis = 'success') {
  let wadah = $('#wadah-toast');
  if (!wadah) {
    wadah = document.createElement('div');
    wadah.id = 'wadah-toast';
    wadah.className = 'toast-container position-fixed top-0 end-0 p-3';
    document.body.appendChild(wadah);
  }
  const ikon = { success: 'bi-check-circle-fill', danger: 'bi-x-octagon-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' }[jenis];
  const el = document.createElement('div');
  el.className = `toast align-items-center text-bg-${jenis} border-0`;
  el.setAttribute('role', jenis === 'danger' ? 'alert' : 'status');
  el.innerHTML = `<div class="d-flex"><div class="toast-body"><i class="bi ${ikon} me-2"></i>${esc(pesan)}</div>
    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>`;
  wadah.appendChild(el);
  const t = new bootstrap.Toast(el, { delay: jenis === 'danger' ? 6000 : 3500 });
  el.addEventListener('hidden.bs.toast', () => el.remove());
  t.show();
}

/**
 * Tutup modal dengan aman. Bootstrap mengabaikan hide() selama animasi buka masih berjalan
 * (klik cepat, perangkat lambat), jadi tunggu event "shown" dulu bila perlu.
 */
export function tutupModal(el) {
  const m = bootstrap.Modal.getOrCreateInstance(el);
  if (el.classList.contains('show') && !m._isTransitioning) m.hide();
  else el.addEventListener('shown.bs.modal', () => m.hide(), { once: true });
}

// ---------- Modal konfirmasi
export function konfirmasi({ judul = 'Konfirmasi', pesan, tombol = 'Ya, lanjutkan', bahaya = false }) {
  return new Promise((resolve) => {
    const el = document.createElement('div');
    el.className = 'modal fade';
    el.tabIndex = -1;
    el.innerHTML = `<div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">${esc(judul)}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">${esc(pesan)}</div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
      <button type="button" class="btn ${bahaya ? 'btn-danger' : 'btn-primary'}" data-ya>${esc(tombol)}</button></div></div></div>`;
    document.body.appendChild(el);
    const m = new bootstrap.Modal(el);
    let ya = false;
    el.querySelector('[data-ya]').onclick = () => { ya = true; tutupModal(el); };
    el.addEventListener('hidden.bs.modal', () => { el.remove(); resolve(ya); });
    m.show();
  });
}

// ---------- Form
export function bersihkanError(form) {
  $$('.is-invalid', form).forEach((e) => e.classList.remove('is-invalid'));
  $$('.invalid-feedback.dinamis', form).forEach((e) => e.remove());
  const a = $('.alert-form', form);
  if (a) a.remove();
}

/** Tampilkan error API pada form: errors per field + pesan umum. */
export function tampilkanError(form, err) {
  bersihkanError(form);
  const errors = err.errors || {};
  let adaField = false;
  Object.entries(errors).forEach(([field, pesan]) => {
    const input = form.querySelector(`[name="${field}"]`);
    if (!input) return;
    adaField = true;
    input.classList.add('is-invalid');
    const fb = document.createElement('div');
    fb.className = 'invalid-feedback dinamis';
    fb.textContent = pesan;
    (input.closest('.input-group') || input).insertAdjacentElement('afterend', fb);
    if (input.closest('.input-group')) fb.style.display = 'block';
  });
  const alert = document.createElement('div');
  alert.className = 'alert alert-danger alert-form py-2';
  alert.textContent = err.message || 'Terjadi kesalahan';
  form.prepend(alert);
  if (!adaField) alert.scrollIntoView({ block: 'nearest' });
}

/** Jalankan aksi async dengan tombol nonaktif + spinner. */
export async function denganTombol(btn, fn) {
  const asli = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${esc(btn.dataset.memuat || 'Memproses…')}`;
  try { return await fn(); } finally { btn.disabled = false; btn.innerHTML = asli; }
}

export const formData = (form) => Object.fromEntries(new FormData(form).entries());

export function isiSelect(select, opsi, { kosong = '— Pilih —', nilai } = {}) {
  select.innerHTML = (kosong !== null ? `<option value="">${esc(kosong)}</option>` : '') +
    opsi.map((o) => `<option value="${esc(o.value)}"${String(o.value) === String(nilai ?? '') ? ' selected' : ''}>${esc(o.label)}</option>`).join('');
}

export const memuat = (teks = 'Memuat data…') => `<div class="memuat"><span class="spinner-border spinner-border-sm me-2"></span>${esc(teks)}</div>`;
export const kosong = (teks, aksi = '') => `<div class="kosong"><i class="bi bi-inbox"></i>${esc(teks)}${aksi ? `<div class="mt-3">${aksi}</div>` : ''}</div>`;
export const infoKartu = (teks, ikon = 'bi-info-circle') =>
  `<div class="alert alert-info d-flex gap-2 align-items-start mb-0"><i class="bi ${ikon} fs-5"></i><div>${esc(teks)}</div></div>`;

// Foto contoh bawaan (BananaLSD, CC BY 4.0) dipakai bila admin belum mengunggah foto penyakit.
const FOTO_CONTOH = ['sigatoka', 'pestalotiopsis', 'cordana'];

export function gambarPenyakit(p, kelas = '') {
  const kunci = String(p?.nama_penyakit || '').trim().toLowerCase();
  const contoh = !p?.gambar && FOTO_CONTOH.includes(kunci);
  const url = p?.gambar || (contoh ? `/assets/img/penyakit/${kunci}.gif` : null);
  return url
    ? `<div class="gambar ${contoh ? 'contoh' : ''} ${kelas}" style="background-image:url('${esc(url)}')" role="img" aria-label="Foto ${esc(p.nama_penyakit)}"></div>`
    : `<div class="gambar ${kelas}" aria-hidden="true"><i class="bi bi-flower1"></i></div>`;
}

export const KREDIT_FOTO = `<p class="kredit">Foto contoh gejala dari <a href="https://pmc.ncbi.nlm.nih.gov/articles/PMC10562173/#tbl2" target="_blank" rel="noopener">BananaLSD</a> ·
  <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">CC BY 4.0</a></p>`;
export const KREDIT_KEBUN = '<a href="https://commons.wikimedia.org/wiki/File:Banana_plantation_-_Flickr_-_exfordy.jpg" target="_blank" rel="noopener">Foto kebun · Brian Snelson, CC BY 2.0</a>';

/** Paginasi sederhana. onPilih(page). */
export function paginasi(wadah, meta, onPilih) {
  const halaman = Math.max(1, Math.ceil(meta.total / meta.per_page));
  if (halaman <= 1) { wadah.innerHTML = ''; return; }
  const p = meta.page;
  const tombol = (n, label = n, nonaktif = false, aktif = false) =>
    `<li class="page-item ${nonaktif ? 'disabled' : ''} ${aktif ? 'active' : ''}"><button class="page-link" data-hal="${n}">${label}</button></li>`;
  let isi = tombol(p - 1, '‹', p === 1);
  for (let i = 1; i <= halaman; i++) {
    if (i === 1 || i === halaman || Math.abs(i - p) <= 1) isi += tombol(i, i, false, i === p);
    else if (Math.abs(i - p) === 2) isi += '<li class="page-item disabled"><span class="page-link">…</span></li>';
  }
  isi += tombol(p + 1, '›', p === halaman);
  wadah.innerHTML = `<nav aria-label="Halaman"><ul class="pagination pagination-sm mb-0">${isi}</ul></nav>`;
  $$('[data-hal]', wadah).forEach((b) => b.onclick = () => onPilih(+b.dataset.hal));
}

export const namaKolom = {
  curah_hujan: 'Curah hujan', luas_terdampak: 'Luas terdampak', jarak_tanam: 'Jarak tanam', fase_pertumbuhan: 'Fase pertumbuhan',
};
