// Satu-satunya tempat fetch ke backend. Semua respons mengikuti kontrak
// { ok, data, meta } atau { ok:false, pesan, errors }.
export class ApiError extends Error {
  constructor(pesan, status, errors) {
    super(pesan);
    this.status = status;
    this.errors = errors || {};
  }
}

export async function api(path, { method = 'GET', body, form } = {}) {
  let res;
  try {
    res = await fetch('/api' + path, {
      method,
      credentials: 'same-origin',
      headers: form ? { Accept: 'application/json' } : { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: form ?? (body !== undefined ? JSON.stringify(body) : undefined),
    });
  } catch {
    throw new ApiError('Tidak dapat terhubung ke server. Periksa koneksi Anda.', 0);
  }
  const json = await res.json().catch(() => ({ ok: false, pesan: 'Respons server tidak valid' }));
  if (res.status === 401 && !path.startsWith('/auth/login')) {
    location.href = '/index.html?habis=1';
    return new Promise(() => {}); // hentikan alur halaman sampai pindah
  }
  if (!json.ok) throw new ApiError(json.pesan || 'Terjadi kesalahan', res.status, json.errors);
  return json;
}

export const get = (p) => api(p);
export const post = (p, body) => api(p, { method: 'POST', body: body ?? {} });
export const put = (p, body) => api(p, { method: 'PUT', body });
export const del = (p) => api(p, { method: 'DELETE' });

/** Bentuk query string dari objek, abaikan nilai kosong. */
export function qs(obj) {
  const p = new URLSearchParams();
  Object.entries(obj).forEach(([k, v]) => { if (v !== '' && v !== null && v !== undefined) p.set(k, v); });
  const s = p.toString();
  return s ? '?' + s : '';
}
