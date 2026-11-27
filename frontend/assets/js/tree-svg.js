// Visualisasi pohon keputusan C4.5 dengan SVG buatan sendiri.
import { esc, angka } from './ui.js';

const WARNA = { akar: '#2E7D32', simpul: '#1976D2', Tinggi: '#D32F2F', Sedang: '#F9A825', Rendah: '#388E3C' };
const TEKS_GELAP = { Sedang: '#3D2A00' };
const LEBAR = 180, TINGGI = 54, JARAK_X = 26, JARAK_Y = 110, PAD = 30;

/**
 * @param {HTMLElement} wadah
 * @param {object} pohon         pohon yang dipakai (model aktif)
 * @param {object|null} penuh    pohon penuh bertanda `dipangkas` (opsional) — bagian dipangkas digambar putus-putus
 * @param {object} info          { perhitungan: {simpul:[...]}, atribut: {A1: 'nama'} }
 */
export function gambarPohon(wadah, pohon, penuh = null, info = {}) {
  const sumber = penuh || pohon;
  const hitungan = Object.fromEntries((info.perhitungan?.simpul || []).map((s) => [s.id, s]));
  let xDaun = 0;
  const simpul = [];
  const garis = [];

  // Tata letak: daun berurutan kiri→kanan, simpul internal di tengah anak-anaknya.
  function tata(node, kedalaman, dipangkas, induk, label) {
    const n = { node, kedalaman, dipangkas, induk, label };
    if (node.tipe === 'daun') {
      n.x = xDaun++;
    } else {
      const anak = node.cabang.map((c) => tata(c.anak, kedalaman + 1, dipangkas || !!node.dipangkas, n, c.nilai));
      n.x = (anak[0].x + anak[anak.length - 1].x) / 2;
    }
    simpul.push(n);
    if (induk) garis.push(n);
    return n;
  }
  const akar = tata(sumber, 0, false, null, null);

  // Simpul yang dipangkas pada pohon penuh juga digambar sebagai daun pengganti (hasil pruning).
  const kedalamanMaks = Math.max(...simpul.map((s) => s.kedalaman));
  const lebar = Math.max(xDaun, 1) * (LEBAR + JARAK_X) - JARAK_X + PAD * 2;
  const tinggi = kedalamanMaks * JARAK_Y + TINGGI + PAD * 2 + 10;
  const px = (s) => PAD + s.x * (LEBAR + JARAK_X) + LEBAR / 2;
  const py = (s) => PAD + s.kedalaman * JARAK_Y;

  const svgGaris = garis.map((s) => {
    const x1 = px(s.induk), y1 = py(s.induk) + TINGGI, x2 = px(s), y2 = py(s);
    const my = (y1 + y2) / 2;
    const putus = s.dipangkas;
    return `<g opacity="${putus ? 0.45 : 1}">
      <path d="M${x1},${y1} C${x1},${my} ${x2},${my} ${x2},${y2}" fill="none" stroke="#8FA58F" stroke-width="1.6" ${putus ? 'stroke-dasharray="6 5"' : ''}/>
      <rect x="${(x1 + x2) / 2 - 38}" y="${my - 11}" width="76" height="22" rx="11" fill="#fff" stroke="#DDE5DD"/>
      <text x="${(x1 + x2) / 2}" y="${my + 4}" text-anchor="middle" font-size="11.5" fill="#1F2A1F">${esc(s.label)}</text></g>`;
  }).join('');

  const svgSimpul = simpul.map((s) => {
    const { node } = s;
    const x = px(s) - LEBAR / 2, y = py(s);
    const daun = node.tipe === 'daun';
    const warna = daun ? WARNA[node.kelas] : (s === akar ? WARNA.akar : WARNA.simpul);
    const teks = daun ? (TEKS_GELAP[node.kelas] || '#fff') : '#fff';
    const putus = s.dipangkas;
    const pangkasDiSini = !daun && node.dipangkas;
    const baris1 = daun ? node.kelas : `${node.atribut} · ${shorten(node.nama, 20)}`;
    const baris2 = daun ? `n = ${node.n}${node.salah ? `, salah ${node.salah}` : ''}` : `n = ${node.n}${node.gain_ratio !== undefined ? ` · GR ${angka(node.gain_ratio)}` : ''}`;
    return `<g class="simpul-pohon" data-id="${esc(node.id)}" tabindex="0" opacity="${putus ? 0.45 : 1}" style="cursor:pointer">
      <rect x="${x}" y="${y}" width="${LEBAR}" height="${TINGGI}" rx="${daun ? 27 : 10}" fill="${warna}"
        ${putus ? 'stroke="#1F2A1F" stroke-dasharray="5 4" stroke-width="1.4"' : ''}/>
      ${pangkasDiSini ? `<rect x="${x - 4}" y="${y - 4}" width="${LEBAR + 8}" height="${TINGGI + 8}" rx="13" fill="none" stroke="#D32F2F" stroke-width="1.6" stroke-dasharray="5 4"/>` : ''}
      <text x="${x + LEBAR / 2}" y="${y + 23}" text-anchor="middle" font-size="13" font-weight="700" fill="${teks}">${esc(baris1)}</text>
      <text x="${x + LEBAR / 2}" y="${y + 41}" text-anchor="middle" font-size="11" fill="${teks}" opacity=".9">${esc(baris2)}</text></g>`;
  }).join('');

  wadah.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="${lebar}" height="${tinggi}" viewBox="0 0 ${lebar} ${tinggi}" role="img"
      aria-label="Pohon keputusan C4.5" font-family="Segoe UI, system-ui, sans-serif">${svgGaris}${svgSimpul}</svg>
    <div class="pohon-tooltip d-none"></div>`;

  // Tooltip dengan entropy, distribusi kelas, dan gain ratio.
  const tip = wadah.querySelector('.pohon-tooltip');
  const peta = Object.fromEntries(simpul.map((s) => [s.node.id, s]));
  wadah.querySelectorAll('.simpul-pohon').forEach((g) => {
    const tampil = () => {
      const s = peta[g.dataset.id];
      const n = s.node;
      const h = hitungan[n.id];
      const d = n.distribusi || {};
      tip.innerHTML = `<strong>${n.tipe === 'daun' ? 'Daun ' + esc(n.kelas) : esc(n.atribut + ' · ' + n.nama)}</strong><br>
        n = ${n.n} (Tinggi ${d.Tinggi ?? 0}, Sedang ${d.Sedang ?? 0}, Rendah ${d.Rendah ?? 0})
        ${h ? `<br>Entropy ${angka(h.entropy)}` : ''}${n.gain_ratio !== undefined ? `<br>Gain ratio ${angka(n.gain_ratio)}` : ''}
        ${n.dipangkas ? '<br><em>Subpohon ini dipangkas</em>' : ''}${s.dipangkas ? '<br><em>Bagian yang dipangkas</em>' : ''}`;
      const r = g.getBoundingClientRect(), w = wadah.getBoundingClientRect();
      tip.style.left = (r.left - w.left + wadah.scrollLeft) + 'px';
      tip.style.top = (r.bottom - w.top + wadah.scrollTop + 6) + 'px';
      tip.classList.remove('d-none');
    };
    g.addEventListener('mouseenter', tampil);
    g.addEventListener('focus', tampil);
    g.addEventListener('mouseleave', () => tip.classList.add('d-none'));
    g.addEventListener('blur', () => tip.classList.add('d-none'));
  });
}

function shorten(s, n) {
  s = String(s || '');
  return s.length > n ? s.slice(0, n - 1) + '…' : s;
}

export const legendaPohon = (adaPangkas) => `<div class="pohon-legenda">
  <span><i class="kotak" style="background:${WARNA.akar}"></i>Akar</span>
  <span><i class="kotak" style="background:${WARNA.simpul}"></i>Simpul internal</span>
  <span><i class="kotak" style="background:${WARNA.Tinggi}"></i>Daun Tinggi</span>
  <span><i class="kotak" style="background:${WARNA.Sedang}"></i>Daun Sedang</span>
  <span><i class="kotak" style="background:${WARNA.Rendah}"></i>Daun Rendah</span>
  ${adaPangkas ? '<span><i class="kotak" style="border:1.6px dashed #D32F2F"></i>Subpohon dipangkas (garis putus-putus)</span>' : ''}</div>`;
