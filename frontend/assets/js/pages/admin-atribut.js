import { guard } from '../auth.js';
import { get, post, put, del } from '../api.js';
import { modalForm } from '../modal-form.js';
import { $, $$, esc, toast, konfirmasi, memuat } from '../ui.js';

await guard('admin', { judul: 'Atribut', menu: 'atribut' });

$('#konten').innerHTML = `
  <div class="judul-halaman"><h1>Atribut</h1>
    <p>Lima atribut kategorikal pembentuk pohon keputusan. Batas tiap nilai ditetapkan bersama pakar dan ditampilkan sebagai petunjuk pada formulir klasifikasi.</p></div>
  <div class="alert alert-warning d-flex gap-2"><i class="bi bi-exclamation-triangle"></i>
    <div>Mengubah atau menghapus nilai atribut tidak mengubah data latih yang sudah tersimpan. Bangun ulang pohon setelah perubahan.</div></div>
  <div id="daftar">${memuat()}</div>`;

let atribut = [];
async function muat() {
  ({ data: atribut } = await get('/atribut'));
  $('#daftar').innerHTML = atribut.map((a) => `
    <div class="kartu mb-3">
      <div class="kartu-head">
        <span class="kode-atribut">${esc(a.kode)}</span>
        <h2 class="kartu-judul">${esc(a.nama_atribut)}</h2>
        ${a.satuan ? `<span class="badge text-bg-light">${esc(a.satuan)}</span>` : ''}
        <button class="btn btn-sm btn-outline-primary ms-auto" data-ubah="${a.id}"><i class="bi bi-pencil me-1"></i>Ubah</button>
      </div>
      <div class="kartu-body">
        ${a.petunjuk ? `<p class="small text-muted"><i class="bi bi-info-circle me-1"></i>${esc(a.petunjuk)}</p>` : ''}
        ${a.sumber_nilai === 'penyakit'
          ? `<p class="small mb-2">Nilai diambil dari <a href="/admin/penyakit.html">Data Penyakit</a>:</p>
             <div class="d-flex flex-wrap gap-2">${a.nilai.map((n) => `<span class="badge text-bg-light fs-6 fw-normal">${esc(n.nilai)}</span>`).join('')}</div>`
          : `<div class="table-responsive"><table class="table table-sm">
              <thead><tr><th>Urutan</th><th>Nilai</th><th class="angka">Batas bawah</th><th class="angka">Batas atas</th><th>Keterangan</th><th></th></tr></thead>
              <tbody>${a.nilai.map((n) => `<tr><td>${n.urutan}</td><td class="fw-semibold">${esc(n.nilai)}</td>
                <td class="angka">${n.batas_bawah ?? '—'}</td><td class="angka">${n.batas_atas ?? '—'}</td><td class="small">${esc(n.keterangan || '')}</td>
                <td class="text-end text-nowrap"><button class="btn btn-sm btn-light" data-ubah-nilai="${n.id}" aria-label="Ubah nilai ${esc(n.nilai)}"><i class="bi bi-pencil"></i></button>
                <button class="btn btn-sm btn-light text-danger" data-hapus-nilai="${n.id}" aria-label="Hapus nilai ${esc(n.nilai)}"><i class="bi bi-trash"></i></button></td></tr>`).join('')}</tbody>
            </table></div>
            <button class="btn btn-sm btn-light mt-2" data-tambah-nilai="${a.id}"><i class="bi bi-plus-lg me-1"></i>Tambah nilai</button>
            <div class="form-text">Batas bawah inklusif, batas atas eksklusif. Kosongkan bila tidak terbatas.</div>`}
      </div>
    </div>`).join('');

  $$('[data-ubah]').forEach((b) => b.onclick = () => formAtribut(atribut.find((a) => a.id === +b.dataset.ubah)));
  const semuaNilai = atribut.flatMap((a) => a.nilai.map((n) => ({ ...n, atribut: a })));
  $$('[data-ubah-nilai]').forEach((b) => b.onclick = () => { const n = semuaNilai.find((x) => x.id === +b.dataset.ubahNilai); formNilai(n.atribut, n); });
  $$('[data-tambah-nilai]').forEach((b) => b.onclick = () => formNilai(atribut.find((a) => a.id === +b.dataset.tambahNilai)));
  $$('[data-hapus-nilai]').forEach((b) => b.onclick = async () => {
    const n = semuaNilai.find((x) => x.id === +b.dataset.hapusNilai);
    if (!await konfirmasi({ judul: 'Hapus nilai', pesan: `Hapus nilai "${n.nilai}" dari ${n.atribut.nama_atribut}?`, tombol: 'Hapus', bahaya: true })) return;
    await del(`/nilai-atribut/${n.id}`);
    toast('Nilai dihapus');
    await muat();
  });
}

function formAtribut(a) {
  modalForm({
    judul: `Ubah atribut ${a.kode}`,
    isi: `<div class="row g-3">
      <div class="col-4"><label class="form-label" for="f-kode">Kode</label><input class="form-control" id="f-kode" name="kode" value="${esc(a.kode)}" required></div>
      <div class="col-8"><label class="form-label" for="f-urut">Urutan</label><input class="form-control" type="number" min="1" id="f-urut" name="urutan" value="${a.urutan}"></div>
      <div class="col-12"><label class="form-label" for="f-nama">Nama atribut</label><input class="form-control" id="f-nama" name="nama_atribut" value="${esc(a.nama_atribut)}" required></div>
      <div class="col-12"><label class="form-label" for="f-satuan">Satuan</label><input class="form-control" id="f-satuan" name="satuan" value="${esc(a.satuan || '')}"></div>
      <div class="col-12"><label class="form-label" for="f-petunjuk">Cara menghitung (petunjuk di formulir)</label>
        <textarea class="form-control" id="f-petunjuk" name="petunjuk" rows="3">${esc(a.petunjuk || '')}</textarea></div></div>`,
    onSimpan: async (d) => { await put(`/atribut/${a.id}`, d); toast('Atribut diperbarui'); await muat(); },
  });
}

function formNilai(a, n = null) {
  modalForm({
    judul: n ? `Ubah nilai ${n.nilai}` : `Tambah nilai ${a.nama_atribut}`,
    isi: `<div class="row g-3">
      <div class="col-8"><label class="form-label" for="f-nilai">Nilai</label><input class="form-control" id="f-nilai" name="nilai" maxlength="30" value="${esc(n?.nilai || '')}" required></div>
      <div class="col-4"><label class="form-label" for="f-urut">Urutan</label><input class="form-control" type="number" min="1" id="f-urut" name="urutan" value="${n?.urutan ?? a.nilai.length + 1}"></div>
      <div class="col-6"><label class="form-label" for="f-bb">Batas bawah ${a.satuan ? `(${esc(a.satuan)})` : ''}</label><input class="form-control" type="number" step="any" id="f-bb" name="batas_bawah" value="${n?.batas_bawah ?? ''}"></div>
      <div class="col-6"><label class="form-label" for="f-ba">Batas atas ${a.satuan ? `(${esc(a.satuan)})` : ''}</label><input class="form-control" type="number" step="any" id="f-ba" name="batas_atas" value="${n?.batas_atas ?? ''}"></div>
      <div class="col-12"><label class="form-label" for="f-ket">Keterangan</label><input class="form-control" id="f-ket" name="keterangan" value="${esc(n?.keterangan || '')}" placeholder="mis. 25 – 75 mm per minggu"></div></div>`,
    onSimpan: async (d) => {
      if (n) await put(`/nilai-atribut/${n.id}`, d);
      else await post(`/atribut/${a.id}/nilai`, d);
      toast('Nilai disimpan');
      await muat();
    },
  });
}

await muat();
