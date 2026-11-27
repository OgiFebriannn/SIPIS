import { guard } from '../auth.js';
import { api, get, post, put, del } from '../api.js';
import { modalForm } from '../modal-form.js';
import { $, $$, esc, toast, konfirmasi, gambarPenyakit, memuat, kosong } from '../ui.js';

await guard('admin', { judul: 'Data Penyakit', menu: 'penyakit' });

$('#konten').innerHTML = `
  <div class="d-flex flex-wrap gap-3 align-items-end judul-halaman">
    <div><h1>Data Penyakit</h1><p>Penyakit daun pisang yang menjadi objek klasifikasi (atribut A5) beserta gejala dan fotonya.</p></div>
    <button class="btn btn-primary ms-auto" id="tambah"><i class="bi bi-plus-lg me-1"></i>Tambah penyakit</button>
  </div>
  <div id="daftar">${memuat()}</div>`;

let data = [];
async function muat() {
  ({ data } = await get('/penyakit'));
  $('#daftar').innerHTML = data.length ? `<div class="row g-3">${data.map((p) => `
    <div class="col-md-6 col-xl-4"><div class="kartu-penyakit">
      ${gambarPenyakit(p)}
      <div class="isi">
        <h3>${esc(p.nama_penyakit)}</h3><div class="latin mb-2">${esc(p.nama_latin || '')}</div>
        <p class="small mb-2">${esc(p.deskripsi || '')}</p>
        ${p.gejala ? `<p class="small text-muted mb-2"><strong>Gejala:</strong> ${esc(p.gejala)}</p>` : ''}
        <span class="badge text-bg-light">${p.jumlah_data_latih} data latih</span>
      </div>
      <div class="d-flex gap-2 px-3 pb-3">
        <button class="btn btn-sm btn-outline-primary" data-ubah="${p.id}"><i class="bi bi-pencil me-1"></i>Ubah</button>
        <button class="btn btn-sm btn-outline-danger ms-auto" data-hapus="${p.id}"><i class="bi bi-trash me-1"></i>Hapus</button>
      </div></div></div>`).join('')}</div>` : `<div class="kartu">${kosong('Belum ada data penyakit.')}</div>`;
  $$('[data-ubah]').forEach((b) => b.onclick = () => form(data.find((p) => p.id === +b.dataset.ubah)));
  $$('[data-hapus]').forEach((b) => b.onclick = () => hapus(data.find((p) => p.id === +b.dataset.hapus)));
}

function form(p = null) {
  modalForm({
    judul: p ? `Ubah ${p.nama_penyakit}` : 'Tambah penyakit',
    besar: true,
    isi: `
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="f-nama">Nama penyakit</label>
          <input class="form-control" id="f-nama" name="nama_penyakit" maxlength="50" required value="${esc(p?.nama_penyakit)}"></div>
        <div class="col-md-6"><label class="form-label" for="f-latin">Nama latin / patogen</label>
          <input class="form-control" id="f-latin" name="nama_latin" maxlength="120" value="${esc(p?.nama_latin)}"></div>
        <div class="col-12"><label class="form-label" for="f-desk">Deskripsi singkat</label>
          <textarea class="form-control" id="f-desk" name="deskripsi" rows="2">${esc(p?.deskripsi)}</textarea></div>
        <div class="col-12"><label class="form-label" for="f-gejala">Gejala</label>
          <textarea class="form-control" id="f-gejala" name="gejala" rows="3">${esc(p?.gejala)}</textarea>
          <div class="form-text">Ditampilkan kepada pengguna untuk membantu mengenali penyakit.</div></div>
        <div class="col-12"><label class="form-label" for="f-gambar">Foto gejala</label>
          <input class="form-control" type="file" id="f-gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
          <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.${p?.gambar ? ' Kosongkan bila tidak ingin mengganti foto.' : ''}</div>
          <img id="pratinjau" class="mt-2 rounded ${p?.gambar ? '' : 'd-none'}" style="max-height:140px" alt="Pratinjau foto" src="${esc(p?.gambar || '')}"></div>
      </div>`,
    onTampil: (f) => {
      f.querySelector('#f-gambar').onchange = (e) => {
        const file = e.target.files[0];
        const img = f.querySelector('#pratinjau');
        if (file) { img.src = URL.createObjectURL(file); img.classList.remove('d-none'); }
      };
    },
    onSimpan: async (d, f) => {
      const file = f.querySelector('#f-gambar').files[0];
      if (file && file.size > 2 * 1024 * 1024) {
        throw Object.assign(new Error('Ukuran gambar maksimal 2 MB'), { status: 422, errors: { gambar: 'Ukuran gambar maksimal 2 MB' } });
      }
      delete d.gambar;
      const res = p ? await put(`/penyakit/${p.id}`, d) : await post('/penyakit', d);
      if (file) {
        const fd = new FormData();
        fd.append('gambar', file);
        await api(`/penyakit/${res.data.id}/gambar`, { method: 'POST', form: fd });
      }
      toast(p ? 'Data penyakit diperbarui' : 'Penyakit ditambahkan');
      await muat();
    },
  });
}

async function hapus(p) {
  const ok = await konfirmasi({ judul: 'Hapus penyakit', pesan: `Hapus "${p.nama_penyakit}" beserta rekomendasinya? Penyakit yang masih dipakai data latih tidak dapat dihapus.`, tombol: 'Hapus', bahaya: true });
  if (!ok) return;
  try {
    await del(`/penyakit/${p.id}`);
    toast('Penyakit dihapus');
    await muat();
  } catch (err) { toast(err.message, 'danger'); }
}

$('#tambah').onclick = () => form();
await muat();
