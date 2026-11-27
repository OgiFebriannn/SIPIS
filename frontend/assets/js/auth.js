import { api } from './api.js';
import { renderLayout } from './layout.js';
import { esc } from './ui.js';

export const DASHBOARD = { admin: '/admin/dashboard.html', pengguna: '/pengguna/dashboard.html' };

/**
 * Pastikan pengguna login dengan peran yang sesuai, lalu render layout.
 * Hanya kenyamanan tampilan — keamanan sebenarnya ada di backend.
 * @param {'admin'|'pengguna'} peran
 * @param {{judul:string, menu:string}} halaman
 */
export async function guard(peran, halaman) {
  const { data: user } = await api('/auth/me');
  if (peran === 'admin' && user.peran !== 'admin') {
    tolak(user);
    return new Promise(() => {});
  }
  renderLayout(user, halaman);
  return user;
}

function tolak(user) {
  document.body.innerHTML = `<div class="min-vh-100 d-grid" style="place-items:center;padding:24px">
    <div class="kartu kartu-body text-center" style="max-width:420px">
      <i class="bi bi-shield-lock" style="font-size:48px;color:var(--kelas-tinggi)"></i>
      <h1 class="h4 mt-2">Anda tidak berhak mengakses halaman ini</h1>
      <p class="text-muted">Halaman ini hanya untuk admin. Anda masuk sebagai ${esc(user.nama)}.</p>
      <a class="btn btn-primary" href="${DASHBOARD[user.peran]}">Kembali ke dashboard</a>
    </div></div>`;
}
