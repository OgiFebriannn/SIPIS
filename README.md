# SPK Daun Pisang

Frontend Laravel 12, Blade, dan Tailwind CSS untuk menentukan prioritas penanganan penyakit daun pisang. Demo memakai penyimpanan browser. Akun, perubahan data, dan riwayat dapat dicoba tanpa MySQL atau proses migrasi.

## Menjalankan demo

Gunakan PHP 8.4 dari MAMP jika mengikuti versi dependensi yang terkunci saat ini. Pada folder proyek, jalankan:

```bash
npm run build
php artisan serve --host=127.0.0.1
```

Buka <http://127.0.0.1:8000/login>. Pada salinan baru, siapkan dependensi dengan `composer install` dan `npm ci`, salin `.env.example` ke `.env`, lalu jalankan `php artisan key:generate`. Demo menggunakan `APP_ENV=local` dan `SESSION_DRIVER=file`.

| Peran | Nama pengguna | Kata sandi |
| --- | --- | --- |
| Admin | `admin` | `demo123` |
| Pengguna | `pengguna` | `demo123` |

## Mencoba alur

- **Pengguna** dapat memilih penyakit, mengisi kondisi kebun, melihat hasil ilustrasi, dan menyimpannya ke riwayat.
- **Admin** dapat mencoba perubahan data, membuka pohon dan aturan ilustrasi, menjalankan simulasi evaluasi, melihat riwayat, dan mencetak laporan. Halaman laporan kosong sampai Pengguna menyimpan hasil di browser yang sama.
- Pada formulir tambah penyakit dan atribut, bagian **Uji dengan susunan awal khusus** menyediakan skenario Cordana dan A6 saat entri tersebut sudah tercatat dalam data awal.
- **Kosongkan contoh** di halaman Model C4.5 dapat digunakan untuk mencoba keadaan model belum tersedia. Pilih **Bangun pohon** untuk memuatnya kembali.
- Status masuk berlaku di tab aktif. Perubahan data dan riwayat demo bertahan dalam penyimpanan situs di browser.

Pohon dan aturan demo mengikuti contoh proposal. Nilai 10-fold pada halaman evaluasi adalah simulasi untuk menguji UI. Data asli, autentikasi, mesin C4.5, dan evaluasi penelitian masuk tahap integrasi.

## Foto

- Foto kebun oleh Brian Snelson, [Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Banana_plantation_-_Flickr_-_exfordy.jpg), [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/). Ditampilkan dengan pemotongan untuk tata letak.
- Foto contoh Sigatoka, Pestalotiopsis, dan Cordana dari [Tabel 2 publikasi BananaLSD oleh Arman dkk.](https://pmc.ncbi.nlm.nih.gov/articles/PMC10562173/#tbl2), [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Foto hanya untuk ilustrasi.
