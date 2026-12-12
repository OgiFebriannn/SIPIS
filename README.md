# SIPIS — Sistem Penentuan Prioritas Penanganan Penyakit Daun Pisang

Aplikasi web untuk menentukan **prioritas penanganan** serangan penyakit daun pisang (Sigatoka, Pestalotiopsis,
Cordana) berdasarkan kondisi kebun, menggunakan **Decision Tree C4.5**. Kelas prioritas pada data latih ditetapkan
dengan aturan skor yang disusun peneliti dari literatur dan wawancara awal pakar, lalu diperiksa dua pakar Agroteknologi.
C4.5 membentuk aturan IF–THEN dari data tersebut, lalu petani atau penyuluh mengisi kondisi kebun dan mendapatkan kelas prioritas
beserta rekomendasi tindakan.

| Kelas | Arti |
|---|---|
| Tinggi | Penanganan segera |
| Sedang | Penanganan terjadwal |
| Rendah | Pemantauan rutin |

Atribut (semua kategorikal): curah hujan seminggu (A1), luas kebun terdampak (A2), jarak antartanaman (A3),
fase pertumbuhan (A4), dan jenis penyakit (A5).

## Fitur

**Admin (pakar)**
- Kelola data penyakit (dengan foto gejala), rekomendasi tindakan per kelas, atribut dan batas tingkatnya, data latih, dan akun pengguna
- Bangun pohon C4.5: entropy, gain, split info, gain ratio, minimal 2 data per cabang, pessimistic error pruning (CF 25%)
- Visualisasi pohon, tabel aturan IF–THEN (ekspor CSV), dan rincian perhitungan tiap simpul
- Evaluasi model dengan stratified 10-fold cross validation: confusion matrix, accuracy, precision, recall; pohon penuh dibandingkan dengan pohon pruning
- Riwayat klasifikasi dan laporan siap cetak

**Pengguna (petani/penyuluh)**
- Klasifikasi dua langkah: pilih penyakit, isi kondisi kebun (dengan kalkulator bantu)
- Hasil prioritas, aturan yang dipakai, jalur keputusan, dan rekomendasi tindakan
- Riwayat klasifikasi pribadi

## Teknologi

- **Backend:** PHP 8.2 native (tanpa framework, tanpa Composer), REST API JSON, PDO MySQL
- **Database:** MySQL 8
- **Frontend:** HTML, Bootstrap 5.3, Bootstrap Icons, JavaScript (ES module), tanpa build step; library disimpan lokal sehingga bisa berjalan tanpa internet

## Struktur

```
backend/
├── public/index.php        front controller /api
├── dev-router.php          router untuk server bawaan PHP
├── config.php              konfigurasi (bisa ditimpa config.local.php)
├── src/
│   ├── Core/               router, request/response, database, auth, validator
│   ├── Controllers/        satu controller per resource
│   ├── Repositories/       semua query SQL
│   └── Services/C45/       algoritma C4.5 murni (tanpa database)
├── database/               schema.sql, seed.php, data-ilustrasi.json
└── tests/                  uji perhitungan manual & uji black box API
frontend/
├── index.html              halaman login
├── admin/  pengguna/       halaman per peran
└── assets/                 css, js, gambar, vendor
```

## Menjalankan

Kebutuhan: PHP 8.2+ (ekstensi `pdo_mysql`, `fileinfo`, `mbstring`) dan MySQL 8 (mis. dari Laragon atau XAMPP).

1. Buat database `sipis_db` beserta tabelnya, lalu isi data awal (jalankan dari folder repo):
   ```powershell
   Get-Content backend\database\schema.sql | mysql -u root
   php backend\database\seed.php
   ```
   `schema.sql` menghapus dan membuat ulang semua tabel di `sipis_db`.
2. Jalankan server dan buka http://localhost:8000:
   ```powershell
   php -S localhost:8000 -t frontend backend/dev-router.php
   ```

Kredensial database lain bisa ditimpa di `backend/config.local.php`, yang mengembalikan array dengan kunci sama
seperti `config.php`. File ini tidak ikut di repo.

Seed membuat akun contoh untuk pengembangan (lihat komentar di `backend/database/seed.php`).
**Ganti password akun tersebut sebelum aplikasi dipakai atau di-hosting.**

## Pengujian

```powershell
php backend\tests\c45_fixture_test.php   # hasil C4.5 dibandingkan dengan perhitungan manual (tanpa database)
php backend\tests\api_smoke_test.php     # skenario black box lewat HTTP pada database terpisah sipis_test
```

Uji API membuat ulang database `sipis_test` dan menyalakan server uji sendiri di port 8765, sehingga `sipis_db`
tidak tersentuh.

## Catatan

- Batas tingkat atribut pada seed mengikuti naskah penelitian: curah hujan < 30 / 30–50 / > 50 mm per minggu,
  luas terdampak ≤ 25 / > 25–50 / > 50% tanaman bergejala, jarak tanam < 2,5 / 2,5–3 / > 3 m. Batas ini usulan peneliti
  yang dinilai relevan oleh pakar, tetapi belum batas baku dan perlu diuji pada kondisi setempat.
- Sistem memakai rentang setengah terbuka (batas bawah ≤ x < batas atas). Nilai yang tepat sama dengan batas
  (50 mm, 25%, 3 m) masuk ke tingkat di atasnya.
- Isi rekomendasi tindakan pada seed masih contoh dari literatur. Ganti lewat menu **Rekomendasi**.
- Data latih bawaan adalah 14 data ilustrasi untuk pengujian. 100 kasus penelitian, skrip analisis, dan hasilnya
  ada di folder `penelitian/`.
- Label kasus berasal dari aturan skor, sehingga akurasi model menunjukkan seberapa baik C4.5 menirukan aturan itu,
  bukan ketepatan terhadap kondisi kebun nyata. Validasi lapangan belum dilakukan.

Dibuat sebagai bagian dari penelitian skripsi Program Studi Teknik Informatika, Universitas Muhammadiyah Kalimantan Timur.

## Kredit

Desain tampilan diadaptasi dari branch `frontend-demo` (Muhammad Arham Bahar). Kredit dan lisensi foto
(Brian Snelson, CC BY 2.0; BananaLSD, CC BY 4.0) ada di [frontend/assets/img/KREDIT.md](frontend/assets/img/KREDIT.md).
