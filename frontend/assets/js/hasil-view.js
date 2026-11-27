// Tampilan hasil klasifikasi (dipakai halaman Hasil dan detail Riwayat).
import { esc, badgeKategori, gambarPenyakit, INFO_KELAS, namaKolom, tanggal } from './ui.js';

export function renderHasil(h) {
  const info = INFO_KELAS[h.kelas];
  const kls = h.kelas.toLowerCase();
  return `
    <div class="banner-kelas ${kls} mb-3" role="status">
      <i class="bi ${info.ikon} ikon" aria-hidden="true"></i>
      <div><div class="kecil">Prioritas penanganan</div><div class="besar">${esc(h.kelas)} — ${esc(h.tindakan_umum)}</div>
        <div class="mt-1">${esc(info.ket)}</div></div>
    </div>
    <div class="row g-3">
      <div class="col-lg-5">
        <div class="kartu-penyakit mb-3">${gambarPenyakit(h.penyakit)}
          <div class="isi"><div class="small text-muted">Penyakit</div><h3>${esc(h.penyakit.nama_penyakit)}</h3>
            <div class="latin mb-2">${esc(h.penyakit.nama_latin || '')}</div>
            ${h.penyakit.gejala ? `<p class="small mb-0"><strong>Gejala:</strong> ${esc(h.penyakit.gejala)}</p>` : ''}</div></div>
        <div class="kartu kartu-body">
          <h3 class="h6">Kondisi kebun</h3>
          <dl class="row mb-0 small">${Object.entries(h.input).map(([k, v]) =>
            `<dt class="col-6 fw-normal text-muted">${esc(namaKolom[k] || k)}</dt><dd class="col-6 fw-semibold">${esc(v)}</dd>`).join('')}</dl>
          ${h.waktu ? `<div class="small text-muted mt-2">Diklasifikasi ${tanggal(h.waktu)}${h.pengguna ? ` oleh ${esc(h.pengguna.nama)}` : ''}</div>` : ''}
        </div>
      </div>
      <div class="col-lg-7">
        <div class="kartu kartu-body mb-3">
          <h3 class="h6">Aturan yang dipakai</h3>
          ${h.aturan ? `<div class="p-3 rounded-3" style="background:var(--sipis-hijau-muda)">
              <span class="fw-bold">${esc(h.aturan.no_aturan || '')}</span> ${esc(h.aturan.kondisi_teks)} <strong>MAKA</strong> prioritas ${esc(h.kelas)}</div>`
            : '<p class="text-muted small mb-0">Aturan tidak tersedia.</p>'}
          ${h.jalur?.length ? `<div class="small text-muted mt-3 mb-2">Jalur keputusan pada pohon:</div>
            <ol class="jalur-langkah">${h.jalur.map((j) => `<li><span class="kode-atribut">${esc(j.kode)}</span> ${esc(j.nama)} = <strong>${esc(j.nilai)}</strong></li>`).join('')}
            <li>Prioritas <strong>${esc(h.kelas)}</strong></li></ol>` : ''}
          ${h.catatan ? `<div class="alert alert-warning small mt-2 mb-0">${esc(h.catatan)}</div>` : ''}
        </div>
        <div class="kartu kartu-body">
          <h3 class="h6">Rekomendasi tindakan</h3>
          ${h.rekomendasi.length ? `<ol class="rek-list">${h.rekomendasi.map((r, i) => `<li><span class="rek-no">${i + 1}</span>
            <div>${badgeKategori(r.kategori)}<div class="mt-1">${esc(r.tindakan)}</div></div></li>`).join('')}</ol>`
            : '<p class="text-muted small mb-0">Belum ada rekomendasi untuk penyakit dan kelas ini. Hubungi admin.</p>'}
          <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Hasil ini merupakan rekomendasi berdasarkan penilaian pakar dan tidak menggantikan pemeriksaan langsung di lapangan.</p>
        </div>
      </div>
    </div>`;
}
