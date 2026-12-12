# Data dan analisis penelitian

- `data_validasi_100_kasus.csv`: 100 kasus sintetis (No, A1 curah hujan, A2 luas terdampak, A3 jarak tanam,
  A4 fase, A5 penyakit, kelas). Kelas ditetapkan dengan aturan skor: A1 Rendah 0/Sedang 1/Tinggi 2; A2 Sempit 0/
  Sedang 2/Luas 4; A3 Renggang 0/Sedang 2/Rapat 4; A4 Vegetatif 1/Generatif Awal 2/Menjelang Panen 1;
  A5 Sigatoka 2/Cordana 1/Pestalotiopsis 0. Jumlah ≥ 9 Tinggi, 5–8 Sedang, ≤ 4 Rendah.
  No 1–80 data latih (Tinggi 28, Sedang 28, Rendah 24), No 81–100 data uji (7, 7, 6).
- `tabel_100_kasus.csv`: kasus beserta skor dan prediksi.
- `c45.py`, `analisis_revisi.py`: C4.5 (gain ratio, m = 2, pessimistic error pruning CF 25%), stratified 10-fold
  cross validation (seed 42), variasi parameter, pembanding (kelas mayoritas, Naive Bayes, regresi logistik ordinal),
  dan kesepakatan pakar (weighted kappa).
- `hasil_analisis.txt`: keluaran skrip.

Jalankan: `python3 analisis_revisi.py` dari folder ini (Python 3, hanya pustaka standar).
