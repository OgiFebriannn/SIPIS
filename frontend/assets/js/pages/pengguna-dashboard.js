import { guard } from '../auth.js';
import { get } from '../api.js';
import { $, esc, badgeKelas, tanggal, gambarPenyakit, KELAS, KREDIT_FOTO, KREDIT_KEBUN } from '../ui.js';

const user = await guard('pengguna', { judul: 'Dasbor', menu: 'dashboard' });
const { data: d } = await get('/dashboard');

$('#konten').innerHTML = `
  <section class="hero mb-4">
    <div class="hero-teks"><h1>Halo, ${esc(user.nama)}</h1>
      <p>Pilih penyakit yang sudah diketahui, isi kondisi kebun, lalu lihat prioritas penanganannya.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-lime" href="/pengguna/klasifikasi.html">Mulai klasifikasi <i class="bi bi-arrow-right"></i></a>
        <a class="btn btn-outline-light btn-hero-sekunder" href="/pengguna/riwayat.html">Lihat riwayat</a>
      </div></div>
    <div class="hero-foto">${KREDIT_KEBUN}</div>
  </section>
  ${d.model_tersedia ? '' : '<div class="alert alert-warning py-2">Model belum tersedia. Klasifikasi dapat dilakukan setelah admin membangun pohon keputusan.</div>'}

  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat hijau"><div class="stat-ikon"><i class="bi bi-clipboard-check"></i></div>
      <div><div class="stat-angka">${d.jumlah_klasifikasi}</div><div class="stat-label">Klasifikasi</div><div class="stat-sub">tersimpan</div></div></div></div>
    ${KELAS.map((k) => `<div class="col-6 col-md-3"><div class="kartu kartu-body h-100 d-flex flex-column justify-content-center">
      ${badgeKelas(k)}<div class="fs-3 fw-bold mt-1">${d.per_kelas[k]}</div></div></div>`).join('')}
  </div>

  <h2 class="h5 mb-3">Kenali penyakit daun pisang</h2>
  <div class="row g-3 mb-4">${d.penyakit.map((p) => `
    <div class="col-md-4"><div class="kartu-penyakit">${gambarPenyakit(p)}
      <div class="isi"><h3>${esc(p.nama_penyakit)}</h3><div class="latin mb-2">${esc(p.nama_latin || '')}</div>
      <p class="small mb-0">${esc(p.gejala || p.deskripsi || '')}</p></div></div></div>`).join('')}</div>
  <div class="mb-4" style="margin-top:-12px">${KREDIT_FOTO}</div>

  ${d.riwayat_terbaru.length ? `<div class="kartu"><div class="kartu-head"><h2 class="kartu-judul">Klasifikasi terakhir</h2>
    <a class="btn btn-sm btn-outline-primary ms-auto" href="/pengguna/riwayat.html">Semua riwayat</a></div>
    <ul class="list-group list-group-flush">${d.riwayat_terbaru.map((r) => `<li class="list-group-item d-flex align-items-center gap-3 py-3">
      <div class="flex-grow-1"><div class="fw-semibold">${esc(r.nama_penyakit)}</div><div class="small text-muted">${tanggal(r.waktu)}</div></div>
      ${badgeKelas(r.kelas_hasil)}</li>`).join('')}</ul></div>` : ''}`;
