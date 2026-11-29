// Ikon garis untuk menu dan merek (diadaptasi dari desain branch frontend-demo).
const PATH = {
  leaf: '<path d="M20 4c-7 0-13 3-13 9a5 5 0 0 0 5 5c6 0 9-6 8-14Z"/><path d="M4 21c2-5 5-8 10-11"/>',
  home: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
  note: '<path d="M8 3h8l4 4v14H4V3h4Zm8 0v5h4M8 12h8m-8 4h8"/>',
  list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
  table: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11m6-11v11M3 14h18"/>',
  tree: '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="2" y="15" width="6" height="5" rx="1"/><rect x="16" y="15" width="6" height="5" rx="1"/><path d="M12 8v4m-7 3v-3h14v3"/>',
  chart: '<path d="M4 4v16h16M8 15l4-5 3 3 5-6"/>',
  history: '<path d="M3 12a9 9 0 1 1 2.6 6.4M3 4v8h8m1-4v5l3 2"/>',
  users: '<circle cx="9" cy="8" r="3"/><path d="M3 21v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2m2-17a3 3 0 0 1 0 6m1 4a5 5 0 0 1 3 5v2"/>',
  printer: '<path d="M6 8V3h12v5m0 9h3V9H3v8h3m0-3h12v7H6z"/>',
  exit: '<path d="M10 4H4v16h6m4-13 5 5-5 5m5-5H9"/>',
};
export const ikon = (nama) => `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${PATH[nama] || ''}</svg>`;
