import { guard } from '../auth.js';
import { get } from '../api.js';
import { $, esc, badgeKelas, persen, tanggal, gambarPenyakit, kosong, KELAS, KREDIT_FOTO, KREDIT_KEBUN } from '../ui.js';

await guard('admin', { judul: 'Dasbor', menu: 'dashboard' });
const { data: d } = await get('/dashboard');

const stat = (warna, ikon, angka, label, sub, href) => `
  <div class="col-6 col-xl-3"><a href="${href}" class="text-reset text-decoration-none">
    <div class="stat ${warna}"><div class="stat-ikon"><i class="bi ${ikon}"></i></div>
    <div><div class="stat-angka">${angka}</div><div class="stat-label">${label}</div><div class="stat-sub">${sub}</div></div></div>
  </a></div>`;

const ev = d.evaluasi_terakhir;
const m = d.model_aktif;
const dl = d.data_latih_per_kelas;

$('#konten').innerHTML = `
  <section class="hero mb-4">
    <div class="hero-teks"><h1>Dasbor Admin</h1>
      <p>Pantau data penyakit, model prioritas, dan penilaian kondisi kebun dalam satu tempat.</p>
      <a class="btn btn-lime" href="/admin/data-latih.html">Kelola data latih <i class="bi bi-arrow-right"></i></a></div>
    <div class="hero-foto">${KREDIT_KEBUN}</div>
  </section>

  <div class="row g-3 mb-4">
    ${stat('hijau', 'bi-bug', d.jumlah_penyakit, 'Penyakit', 'Jenis penyakit daun', '/admin/penyakit.html')}
    ${stat('biru', 'bi-sliders', d.jumlah_atribut, 'Atribut', 'Penentu prioritas', '/admin/atribut.html')}
    ${stat('oranye', 'bi-table', d.jumlah_data_latih, 'Data Latih', 'Kasus dinilai pakar', '/admin/data-latih.html')}
    ${stat('ungu', 'bi-clock-history', d.jumlah_riwayat, 'Riwayat', 'Hasil klasifikasi', '/admin/riwayat.html')}
  </div>

  <div class="row g-3 mb-4">
    <div class="col-lg-7"><div class="kartu h-100">
      <div class="kartu-head"><h2 class="kartu-judul"><i class="bi bi-diagram-3 text-success"></i>Model aktif</h2>
        <a class="btn btn-sm btn-outline-primary ms-auto" href="/admin/model.html">Lihat pohon</a></div>
      <div class="kartu-body">${m ? `
        <div class="row g-3 text-center">
          <div class="col-4"><div class="text-muted small">Jenis pohon</div><div class="fs-5 fw-bold text-capitalize">${esc(m.jenis)}</div></div>
          <div class="col-4"><div class="text-muted small">Simpul / daun</div><div class="fs-5 fw-bold">${m.jumlah_simpul} / ${m.jumlah_daun}</div></div>
          <div class="col-4"><div class="text-muted small">Dilatih dengan</div><div class="fs-5 fw-bold">${m.jumlah_data} data</div></div>
        </div>
        <hr>
        ${ev ? `<div class="d-flex flex-wrap gap-4 align-items-center">
            <div><div class="text-muted small">Akurasi ${ev.k}-fold CV</div><div class="display-6 fw-bold text-success">${persen(ev.akurasi)}</div></div>
            <div><div class="text-muted small">Precision</div><div class="fs-4 fw-semibold">${persen(ev.precision)}</div></div>
            <div><div class="text-muted small">Recall</div><div class="fs-4 fw-semibold">${persen(ev.recall)}</div></div>
            <div class="small text-muted ms-auto">Dievaluasi ${tanggal(ev.dibuat_pada)}</div></div>`
          : `<div class="d-flex align-items-center gap-3 flex-wrap"><span class="text-muted">Model belum dievaluasi dengan cross validation.</span>
             <a class="btn btn-sm btn-primary" href="/admin/evaluasi.html">Jalankan evaluasi</a></div>`}`
        : `<div class="alert alert-info mb-0">Model belum dibangun. <a href="/admin/model.html">Bangun pohon keputusan</a>.</div>`}
      </div></div></div>
    <div class="col-lg-5"><div class="kartu h-100">
      <div class="kartu-head"><h2 class="kartu-judul"><i class="bi bi-pie-chart text-success"></i>Sebaran kelas data latih</h2></div>
      <div class="kartu-body">${KELAS.map((k) => {
        const n = dl[k] || 0; const t = d.jumlah_data_latih || 1;
        return `<div class="mb-3"><div class="d-flex justify-content-between mb-1">${badgeKelas(k)}<strong>${n}</strong></div>
          <div class="progress" style="height:8px" role="progressbar" aria-label="${k}" aria-valuenow="${n}" aria-valuemin="0" aria-valuemax="${t}">
          <div class="progress-bar" style="width:${(n / t) * 100}%;background:var(--kelas-${k.toLowerCase()})"></div></div></div>`;
      }).join('')}
      <p class="small text-muted mb-0">Data yang seimbang antarkelas membantu pohon belajar semua kelas.</p></div></div></div>
  </div>

  <div class="kartu mb-4">
    <div class="kartu-head"><h2 class="kartu-judul"><i class="bi bi-flower1 text-success"></i>Penyakit daun pisang</h2>
      <a class="btn btn-sm btn-outline-primary ms-auto" href="/admin/penyakit.html">Kelola</a></div>
    <div class="kartu-body"><div class="row g-3">${d.penyakit.map((p) => `
      <div class="col-md-4"><div class="kartu-penyakit">${gambarPenyakit(p)}
        <div class="isi"><h3>${esc(p.nama_penyakit)}</h3><div class="latin mb-2">${esc(p.nama_latin || '')}</div>
        <p class="small mb-0 text-muted">${esc(p.deskripsi || '')}</p></div></div></div>`).join('')}
    </div>${KREDIT_FOTO}</div>
  </div>

  <div class="kartu">
    <div class="kartu-head"><h2 class="kartu-judul"><i class="bi bi-clock-history text-success"></i>Riwayat klasifikasi terbaru</h2>
      <a class="btn btn-sm btn-outline-primary ms-auto" href="/admin/riwayat.html">Lihat semua</a></div>
    ${d.riwayat_terbaru.length ? `<div class="table-responsive"><table class="table table-hover">
      <thead><tr><th>Waktu</th><th>Pengguna</th><th>Penyakit</th><th>Aturan</th><th>Prioritas</th></tr></thead>
      <tbody>${d.riwayat_terbaru.map((r) => `<tr><td>${tanggal(r.waktu)}</td><td>${esc(r.nama_pengguna)}</td>
        <td>${esc(r.nama_penyakit)}</td><td><small>${esc(r.aturan_teks)}</small></td><td>${badgeKelas(r.kelas_hasil)}</td></tr>`).join('')}</tbody>
      </table></div>` : kosong('Belum ada riwayat klasifikasi.')}
  </div>`;
