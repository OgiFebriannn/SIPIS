import { api } from './api.js';
import { esc, inisial, toast, $ } from './ui.js';
import { ikon } from './ikon.js';

const MENU = {
  admin: [
    ['-', 'Ruang kerja'],
    ['dashboard', 'Dasbor', 'home', '/admin/dashboard.html'],
    ['penyakit', 'Data Penyakit', 'leaf', '/admin/penyakit.html'],
    ['rekomendasi', 'Rekomendasi', 'note', '/admin/rekomendasi.html'],
    ['atribut', 'Atribut', 'list', '/admin/atribut.html'],
    ['data-latih', 'Data Latih', 'table', '/admin/data-latih.html'],
    ['-', 'Model & hasil'],
    ['model', 'Pohon Keputusan', 'tree', '/admin/model.html'],
    ['evaluasi', 'Evaluasi Model', 'chart', '/admin/evaluasi.html'],
    ['riwayat', 'Riwayat Klasifikasi', 'history', '/admin/riwayat.html'],
    ['laporan', 'Laporan', 'printer', '/admin/laporan.html'],
    ['-', 'Akun'],
    ['pengguna', 'Pengguna', 'users', '/admin/pengguna.html'],
  ],
  pengguna: [
    ['-', 'Ruang kerja'],
    ['dashboard', 'Dasbor', 'home', '/pengguna/dashboard.html'],
    ['klasifikasi', 'Klasifikasi', 'leaf', '/pengguna/klasifikasi.html'],
    ['riwayat', 'Riwayat Klasifikasi', 'history', '/pengguna/riwayat.html'],
  ],
};

export function renderLayout(user, { judul, menu }) {
  document.title = `${judul} · SIPIS`;
  const sidebar = $('#sidebar');
  const beranda = `/${user.peran}/dashboard.html`;
  const items = MENU[user.peran].map(([id, label, gambar, href]) => id === '-'
    ? `<li class="menu-label">${esc(label)}</li>`
    : `<li><a href="${href}" class="${id === menu ? 'aktif' : ''}"${id === menu ? ' aria-current="page"' : ''}>${ikon(gambar)}${esc(label)}</a></li>`).join('');
  sidebar.className = 'app-sidebar';
  sidebar.innerHTML = `
    <a class="brand" href="${beranda}">
      <span class="brand-mark">${ikon('leaf')}</span>
      <span><strong>SPK Daun Pisang</strong><small>Prioritas penanganan</small></span>
    </a>
    <nav aria-label="Menu utama"><ul class="menu">${items}</ul></nav>
    <div class="sidebar-bawah"><button type="button" class="logout" id="menu-logout">${ikon('exit')}Keluar</button></div>`;

  const peran = user.peran === 'admin' ? 'Admin' : 'Pengguna';
  $('#topbar').className = 'topbar';
  $('#topbar').innerHTML = `
    <div class="lokasi">
      <button class="btn btn-light d-lg-none" id="buka-menu" aria-label="Buka menu"><i class="bi bi-list fs-5"></i></button>
      <span class="area d-none d-sm-inline">${peran} /</span> <strong>${esc(judul)}</strong>
    </div>
    <div class="dropdown">
      <button class="akun d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
        <span class="avatar">${inisial(user.nama)}</span>
        <span class="d-none d-sm-inline text-start lh-sm"><span class="d-block fw-semibold">${esc(user.nama)}</span><small>${peran}</small></span>
        <i class="bi bi-chevron-down small"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><button class="dropdown-item" id="menu-password"><i class="bi bi-key me-2"></i>Ganti password</button></li>
      </ul>
    </div>`;

  let tirai = $('.sidebar-tirai');
  if (!tirai) {
    tirai = document.createElement('div');
    tirai.className = 'sidebar-tirai';
    document.body.appendChild(tirai);
  }
  const tutup = () => { sidebar.classList.remove('terbuka'); tirai.classList.remove('tampil'); };
  $('#buka-menu').onclick = () => { sidebar.classList.add('terbuka'); tirai.classList.add('tampil'); };
  tirai.onclick = tutup;
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutup(); });

  $('#menu-logout').onclick = async () => {
    try { await api('/auth/logout', { method: 'POST', body: {} }); } catch { /* tetap keluar */ }
    location.href = '/index.html';
  };
  $('#menu-password').onclick = gantiPassword;
}

function gantiPassword() {
  const el = document.createElement('div');
  el.className = 'modal fade';
  el.tabIndex = -1;
  el.innerHTML = `<div class="modal-dialog modal-dialog-centered"><form class="modal-content" novalidate>
    <div class="modal-header"><h5 class="modal-title">Ganti password</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label" for="pw-lama">Password lama</label><input id="pw-lama" type="password" name="password_lama" class="form-control" autocomplete="current-password" required></div>
      <div class="mb-1"><label class="form-label" for="pw-baru">Password baru</label><input id="pw-baru" type="password" name="password_baru" class="form-control" autocomplete="new-password" minlength="6" required>
      <div class="form-text">Minimal 6 karakter.</div></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan password</button></div>
  </form></div>`;
  document.body.appendChild(el);
  const m = new bootstrap.Modal(el);
  const form = el.querySelector('form');
  form.onsubmit = async (e) => {
    e.preventDefault();
    const { tampilkanError, denganTombol, formData, tutupModal } = await import('./ui.js');
    await denganTombol(form.querySelector('[type=submit]'), async () => {
      try {
        await api('/auth/password', { method: 'POST', body: formData(form) });
        tutupModal(el);
        toast('Password berhasil diubah');
      } catch (err) { tampilkanError(form, err); }
    });
  };
  el.addEventListener('hidden.bs.modal', () => el.remove());
  m.show();
}
