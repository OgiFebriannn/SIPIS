import { api } from '../api.js';
import { DASHBOARD } from '../auth.js';
import { $, tampilkanError, bersihkanError, denganTombol, formData } from '../ui.js';

const form = $('#form-login');
const params = new URLSearchParams(location.search);
if (params.get('habis')) {
  $('#info-login').innerHTML = '<div class="alert alert-warning py-2">Sesi berakhir, silakan masuk kembali.</div>';
}

// Sudah login → langsung ke dashboard.
fetch('/api/auth/me', { credentials: 'same-origin' })
  .then((r) => (r.ok ? r.json() : null))
  .then((j) => { if (j?.ok) location.replace(DASHBOARD[j.data.peran]); })
  .catch(() => {});

$('#lihat-password').onclick = () => {
  const i = $('#password');
  const tampil = i.type === 'password';
  i.type = tampil ? 'text' : 'password';
  $('#lihat-password').innerHTML = `<i class="bi ${tampil ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
  $('#lihat-password').setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
};

form.onsubmit = async (e) => {
  e.preventDefault();
  bersihkanError(form);
  $('#info-login').innerHTML = '';
  const data = formData(form);
  const errors = {};
  if (!data.username.trim()) errors.username = 'Username wajib diisi';
  if (!data.password) errors.password = 'Password wajib diisi';
  if (Object.keys(errors).length) {
    tampilkanError(form, { message: 'Username dan password wajib diisi', errors });
    return;
  }
  await denganTombol(form.querySelector('[type=submit]'), async () => {
    try {
      const { data: user } = await api('/auth/login', { method: 'POST', body: data });
      location.replace(DASHBOARD[user.peran]);
    } catch (err) {
      tampilkanError(form, err);
    }
  });
};
