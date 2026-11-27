import { guard } from '../auth.js';
import { get, post, put, del } from '../api.js';
import { modalForm } from '../modal-form.js';
import { $, $$, esc, toast, konfirmasi, tanggal, memuat } from '../ui.js';

const saya = await guard('admin', { judul: 'Pengguna', menu: 'pengguna' });

$('#konten').innerHTML = `
  <div class="d-flex flex-wrap gap-3 align-items-end judul-halaman">
    <div><h1>Pengguna</h1><p>Akun admin (pakar) dan pengguna (petani/penyuluh). Tidak ada pendaftaran mandiri; akun dibuat di sini.</p></div>
    <button class="btn btn-primary ms-auto" id="tambah"><i class="bi bi-person-plus me-1"></i>Tambah pengguna</button>
  </div>
  <div class="kartu" id="daftar">${memuat()}</div>`;

let data = [];
async function muat() {
  ({ data } = await get('/pengguna'));
  $('#daftar').innerHTML = `<div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Dibuat</th><th></th></tr></thead>
    <tbody>${data.map((u) => `<tr><td class="fw-semibold">${esc(u.nama)}${u.id === saya.id ? ' <span class="badge text-bg-light">Anda</span>' : ''}</td>
      <td>${esc(u.username)}</td><td>${u.peran === 'admin' ? '<span class="badge text-bg-success">Admin</span>' : '<span class="badge text-bg-secondary">Pengguna</span>'}</td>
      <td>${u.aktif ? '<span class="text-success"><i class="bi bi-check-circle me-1"></i>Aktif</span>' : '<span class="text-muted"><i class="bi bi-slash-circle me-1"></i>Nonaktif</span>'}</td>
      <td class="small">${tanggal(u.dibuat_pada, false)}</td>
      <td class="text-end text-nowrap"><button class="btn btn-sm btn-light" data-ubah="${u.id}" aria-label="Ubah ${esc(u.nama)}"><i class="bi bi-pencil"></i></button>
        ${u.id !== saya.id ? `<button class="btn btn-sm btn-light text-danger" data-hapus="${u.id}" aria-label="Hapus ${esc(u.nama)}"><i class="bi bi-trash"></i></button>` : ''}</td></tr>`).join('')}</tbody></table></div>`;
  $$('[data-ubah]').forEach((b) => b.onclick = () => form(data.find((u) => u.id === +b.dataset.ubah)));
  $$('[data-hapus]').forEach((b) => b.onclick = async () => {
    const u = data.find((x) => x.id === +b.dataset.hapus);
    if (!await konfirmasi({ judul: 'Hapus pengguna', pesan: `Hapus akun "${u.nama}"? Riwayat klasifikasinya juga akan terhapus.`, tombol: 'Hapus', bahaya: true })) return;
    try { await del(`/pengguna/${u.id}`); toast('Pengguna dihapus'); await muat(); } catch (err) { toast(err.message, 'danger'); }
  });
}

function form(u = null) {
  modalForm({
    judul: u ? `Ubah ${u.nama}` : 'Tambah pengguna',
    isi: `<div class="row g-3">
      <div class="col-12"><label class="form-label" for="f-nama">Nama lengkap</label><input class="form-control" id="f-nama" name="nama" value="${esc(u?.nama || '')}" required></div>
      <div class="col-md-6"><label class="form-label" for="f-user">Username</label><input class="form-control" id="f-user" name="username" value="${esc(u?.username || '')}" autocomplete="off" required></div>
      <div class="col-md-6"><label class="form-label" for="f-peran">Peran</label><select class="form-select" id="f-peran" name="peran">
        <option value="pengguna" ${u?.peran !== 'admin' ? 'selected' : ''}>Pengguna (petani/penyuluh)</option><option value="admin" ${u?.peran === 'admin' ? 'selected' : ''}>Admin (pakar)</option></select></div>
      <div class="col-12"><label class="form-label" for="f-pw">Password${u ? ' baru' : ''}</label><input class="form-control" type="password" id="f-pw" name="password" autocomplete="new-password" ${u ? '' : 'required'} minlength="6">
        <div class="form-text">${u ? 'Kosongkan bila tidak ingin mengganti. ' : ''}Minimal 6 karakter.</div></div>
      <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="f-aktif" ${u?.aktif === false ? '' : 'checked'}>
        <label class="form-check-label" for="f-aktif">Akun aktif</label></div></div></div>`,
    onSimpan: async (d, f) => {
      d.aktif = f.querySelector('#f-aktif').checked;
      if (u) await put(`/pengguna/${u.id}`, d); else await post('/pengguna', d);
      toast(u ? 'Pengguna diperbarui' : 'Pengguna ditambahkan');
      await muat();
    },
  });
}

$('#tambah').onclick = () => form();
await muat();
