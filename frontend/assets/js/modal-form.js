import { esc, tampilkanError, denganTombol, formData, tutupModal } from './ui.js';

/**
 * Modal berisi form. onSimpan(data, form) boleh melempar ApiError → ditampilkan di form.
 * Mengembalikan elemen form (sudah di DOM) agar pemanggil bisa mengisi select, dsb.
 */
export function modalForm({ judul, isi, tombol = 'Simpan', besar = false, onSimpan, onTampil }) {
  const el = document.createElement('div');
  el.className = 'modal fade';
  el.tabIndex = -1;
  el.innerHTML = `<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable ${besar ? 'modal-lg' : ''}">
    <form class="modal-content" novalidate>
      <div class="modal-header"><h5 class="modal-title">${esc(judul)}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">${isi}</div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" data-memuat="Menyimpan…">${esc(tombol)}</button></div>
    </form></div>`;
  document.body.appendChild(el);
  const modal = new bootstrap.Modal(el);
  const form = el.querySelector('form');
  form.onsubmit = async (e) => {
    e.preventDefault();
    await denganTombol(form.querySelector('[type=submit]'), async () => {
      try {
        await onSimpan(formData(form), form);
        tutupModal(el);
      } catch (err) {
        if (err.status === undefined) throw err;
        tampilkanError(form, err);
      }
    });
  };
  el.addEventListener('shown.bs.modal', () => {
    form.querySelector('input:not([type=hidden]),select,textarea')?.focus();
    onTampil?.(form);
  });
  el.addEventListener('hidden.bs.modal', () => el.remove());
  modal.show();
  return form;
}
