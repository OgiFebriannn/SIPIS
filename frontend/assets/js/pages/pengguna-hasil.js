import { guard } from '../auth.js';
import { post } from '../api.js';
import { renderHasil } from '../hasil-view.js';
import { $, toast, denganTombol } from '../ui.js';

await guard('pengguna', { judul: 'Hasil Klasifikasi', menu: 'klasifikasi' });

const hasil = JSON.parse(sessionStorage.getItem('sipis_hasil') || 'null');
const input = JSON.parse(sessionStorage.getItem('sipis_input') || 'null');
const TOMBOL_TERSIMPAN = '<i class="bi bi-check2 me-1"></i>Tersimpan';

if (!hasil || !input) {
  location.replace('/pengguna/klasifikasi.html');
} else {
  // Hasil tetap bisa dilihat setelah disimpan atau halaman dimuat ulang, tetapi tidak tersimpan dua kali.
  const sudahDisimpan = sessionStorage.getItem('sipis_tersimpan') === '1';
  $('#konten').innerHTML = `
    <div class="d-flex flex-wrap gap-2 align-items-end judul-halaman">
      <div><h1>Hasil Klasifikasi</h1><p>Prioritas penanganan berdasarkan aturan pohon keputusan C4.5.</p></div>
      <div class="ms-auto d-flex gap-2 flex-wrap no-print">
        <a class="btn btn-outline-primary" href="/pengguna/klasifikasi.html"><i class="bi bi-arrow-left me-1"></i>Ubah input</a>
        <button class="btn btn-primary" id="simpan" data-memuat="Menyimpan…" ${sudahDisimpan ? 'disabled' : ''}>
          ${sudahDisimpan ? TOMBOL_TERSIMPAN : '<i class="bi bi-bookmark-plus me-1"></i>Simpan ke riwayat'}</button>
      </div>
    </div>
    ${renderHasil(hasil)}`;

  $('#simpan').onclick = async (e) => {
    const btn = e.currentTarget;
    let berhasil = false;
    await denganTombol(btn, async () => {
      try {
        await post('/riwayat', input);
        sessionStorage.setItem('sipis_tersimpan', '1');
        berhasil = true;
        toast('Hasil disimpan ke riwayat');
      } catch (err) { toast(err.message, 'danger'); }
    });
    if (berhasil) {
      btn.disabled = true;
      btn.innerHTML = TOMBOL_TERSIMPAN;
    }
  };
}
