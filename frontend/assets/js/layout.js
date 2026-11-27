import { api } from './api.js';
import { esc, inisial, toast, $ } from './ui.js';

const MENU = {
  admin: [
    ['dashboard', 'Dashboard', 'bi-grid-1x2', '/admin/dashboard.html'],
    ['-', 'Data master'],
    ['penyakit', 'Data Penyakit', 'bi-bug', '/admin/penyakit.html'],
    ['rekomendasi', 'Rekomendasi', 'bi-card-checklist', '/admin/rekomendasi.html'],
    ['atribut', 'Atribut', 'bi-sliders', '/admin/atribut.html'],
    ['data-latih', 'Data Latih', 'bi-table', '/admin/data-latih.html'],
    ['-', 'Model C4.5'],
    ['model', 'Pohon Keputusan', 'bi-diagram-3', '/admin/model.html'],
    ['evaluasi', 'Evaluasi Model', 'bi-bar-chart-line', '/admin/evaluasi.html'],
    ['-', 'Hasil'],
    ['riwayat', 'Riwayat Klasifikasi', 'bi-clock-history', '/admin/riwayat.html'],
    ['laporan', 'Laporan', 'bi-printer', '/admin/laporan.html'],
    ['pengguna', 'Pengguna', 'bi-people', '/admin/pengguna.html'],
  ],
  pengguna: [
    ['dashboard', 'Dashboard', 'bi-house', '/pengguna/dashboard.html'],
    ['klasifikasi', 'Klasifikasi', 'bi-clipboard2-pulse', '/pengguna/klasifikasi.html'],
    ['riwayat', 'Riwayat Klasifikasi', 'bi-clock-history', '/pengguna/riwayat.html'],
  ],
};

export function renderLayout(user, { judul, menu }) {
  document.title = `${judul} · SIPIS`;
  const sidebar = $('#sidebar');
  const items = MENU[user.peran].map(([id, label, ikon, href]) => id === '-'
    ? `<li class="menu-label">${esc(label)}</li>`
    : `<li><a href="${href}" class="${id === menu ? 'aktif' : ''}"${id === menu ? ' aria-current="page"' : ''}><i class="bi ${ikon}"></i>${esc(label)}</a></li>`).join('');
  sidebar.className = 'app-sidebar';
  sidebar.innerHTML = `
    <a class="brand" href="${MENU[user.peran][0][3]}">
      <span class="brand-logo"><i class="bi bi-flower1"></i></span>
      <span><span class="brand-nama d-block">SIPIS</span><span class="brand-sub">Prioritas Penyakit Daun Pisang</span></span>
    </a>
    <ul class="menu">${items}</ul>`;

  const beranda = MENU[user.peran][0];
  $('#topbar').className = 'topbar';
  $('#topbar').innerHTML = `
    <button class="btn btn-light d-lg-none" id="buka-menu" aria-label="Buka menu"><i class="bi bi-list fs-5"></i></button>
    <nav aria-label="breadcrumb" class="d-none d-sm-block"><ol class="breadcrumb">
      ${menu !== 'dashboard' ? `<li class="breadcrumb-item"><a href="${beranda[3]}">Dashboard</a></li>` : ''}
      <li class="breadcrumb-item active" aria-current="page">${esc(judul)}</li></ol></nav>
    <div class="ms-auto dropdown">
      <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="avatar">${inisial(user.nama)}</span>
        <span class="d-none d-md-inline text-start lh-sm"><span class="d-block fw-semibold">${esc(user.nama)}</span>
          <small class="text-muted">${user.peran === 'admin' ? 'Admin (pakar)' : 'Pengguna'}</small></span>
        <i class="bi bi-chevron-down small"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><button class="dropdown-item" id="menu-password"><i class="bi bi-key me-2"></i>Ganti password</button></li>
        <li><hr class="dropdown-divider"></li>
        <li><button class="dropdown-item text-danger" id="menu-logout"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></li>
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
