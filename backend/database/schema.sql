-- SIPIS — skema MySQL 8.0 (utf8mb4, InnoDB)
-- Jalankan: mysql -u root < backend/database/schema.sql   (database: sipis_db)  (salin file ini ke sana)

SET NAMES utf8mb4; -- wajib: teks berisi karakter non-ASCII (mis. tanda –)
CREATE DATABASE IF NOT EXISTS sipis_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sipis_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS riwayat_klasifikasi, evaluasi, aturan_pohon, model, data_latih,
  nilai_atribut, atribut, rekomendasi, penyakit, pengguna;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE pengguna (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  peran         ENUM('admin','pengguna') NOT NULL DEFAULT 'pengguna',
  aktif         TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE penyakit (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_penyakit VARCHAR(50)  NOT NULL UNIQUE,
  nama_latin    VARCHAR(120) NULL,
  deskripsi     TEXT NULL,
  gejala        TEXT NULL,
  gambar        VARCHAR(255) NULL,           -- path publik, mis. /uploads/penyakit/1.jpg
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE rekomendasi (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  penyakit_id     INT UNSIGNED NOT NULL,
  kelas_prioritas ENUM('Tinggi','Sedang','Rendah') NOT NULL,
  urutan          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  kategori        ENUM('sanitasi','kultur_teknis','hayati','kimia','terpadu','pemantauan') NOT NULL,
  tindakan        TEXT NOT NULL,
  CONSTRAINT fk_rek_penyakit FOREIGN KEY (penyakit_id) REFERENCES penyakit(id) ON DELETE CASCADE,
  INDEX idx_rek (penyakit_id, kelas_prioritas, urutan)
) ENGINE=InnoDB;

CREATE TABLE atribut (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode         VARCHAR(5)  NOT NULL UNIQUE,  -- A1..A5
  kolom        VARCHAR(30) NOT NULL UNIQUE,  -- nama kolom di data_latih
  nama_atribut VARCHAR(100) NOT NULL,
  tipe         ENUM('kategorikal') NOT NULL DEFAULT 'kategorikal',
  satuan       VARCHAR(30) NULL,
  petunjuk     TEXT NULL,                    -- cara menghitung, tampil di UI
  urutan       TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE nilai_atribut (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  atribut_id  INT UNSIGNED NOT NULL,
  nilai       VARCHAR(30) NOT NULL,
  batas_bawah DECIMAL(10,2) NULL,            -- inklusif; NULL = tak terbatas
  batas_atas  DECIMAL(10,2) NULL,            -- eksklusif; NULL = tak terbatas
  keterangan  VARCHAR(255) NULL,
  urutan      TINYINT UNSIGNED NOT NULL,
  CONSTRAINT fk_nilai_atribut FOREIGN KEY (atribut_id) REFERENCES atribut(id) ON DELETE CASCADE,
  UNIQUE KEY uq_nilai (atribut_id, nilai)
) ENGINE=InnoDB;

CREATE TABLE data_latih (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  penyakit_id      INT UNSIGNED NOT NULL,
  curah_hujan      VARCHAR(30) NOT NULL,
  luas_terdampak   VARCHAR(30) NOT NULL,
  jarak_tanam      VARCHAR(30) NOT NULL,
  fase_pertumbuhan VARCHAR(30) NOT NULL,
  kelas_prioritas  ENUM('Tinggi','Sedang','Rendah') NOT NULL,
  fold             TINYINT UNSIGNED NULL,    -- diisi sistem saat cross validation
  sumber           ENUM('pakar','ilustrasi') NOT NULL DEFAULT 'pakar',
  catatan          VARCHAR(255) NULL,
  dibuat_pada      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_dl_penyakit FOREIGN KEY (penyakit_id) REFERENCES penyakit(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE model (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jenis            ENUM('penuh','pruning') NOT NULL,
  aktif            TINYINT(1) NOT NULL DEFAULT 0,
  jumlah_data      INT UNSIGNED NOT NULL,
  jumlah_simpul    INT UNSIGNED NOT NULL,
  jumlah_daun      INT UNSIGNED NOT NULL,
  akurasi_latih    DECIMAL(7,4) NULL,
  pohon_json       LONGTEXT NOT NULL,
  perhitungan_json LONGTEXT NULL,            -- entropy/gain/split/GR per simpul + tabel pruning
  dibuat_oleh      INT UNSIGNED NULL,
  dibuat_pada      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_model_user FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE aturan_pohon (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  model_id        INT UNSIGNED NOT NULL,
  no_aturan       VARCHAR(10) NOT NULL,      -- R1, R2, ...
  kondisi_json    TEXT NOT NULL,             -- [{"kode":"A3","nilai":"Sedang"}]
  kondisi_teks    VARCHAR(500) NOT NULL,     -- JIKA A3 = Sedang DAN ...
  kelas_prioritas ENUM('Tinggi','Sedang','Rendah') NOT NULL,
  jumlah_data     INT UNSIGNED NOT NULL DEFAULT 0,
  jumlah_salah    INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_aturan_model FOREIGN KEY (model_id) REFERENCES model(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE evaluasi (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  k                TINYINT UNSIGNED NOT NULL,
  seed             INT NOT NULL,
  jumlah_data      INT UNSIGNED NOT NULL,
  model_penuh_id   INT UNSIGNED NULL,
  model_pruning_id INT UNSIGNED NULL,
  jenis_terpilih   ENUM('penuh','pruning') NOT NULL,
  akurasi_penuh    DECIMAL(7,4) NOT NULL,
  std_penuh        DECIMAL(7,4) NOT NULL,
  akurasi_pruning  DECIMAL(7,4) NOT NULL,
  std_pruning      DECIMAL(7,4) NOT NULL,
  precision_macro  DECIMAL(7,4) NOT NULL,   -- milik jenis terpilih
  recall_macro     DECIMAL(7,4) NOT NULL,
  confusion_json   TEXT NOT NULL,           -- {"penuh":{...},"pruning":{...}}
  per_fold_json    TEXT NOT NULL,           -- [{fold, n_uji, akurasi_penuh, akurasi_pruning}]
  per_kelas_json   TEXT NOT NULL,           -- precision/recall per kelas per jenis
  dijalankan_oleh  INT UNSIGNED NULL,
  dibuat_pada      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_eval_penuh   FOREIGN KEY (model_penuh_id)   REFERENCES model(id) ON DELETE SET NULL,
  CONSTRAINT fk_eval_pruning FOREIGN KEY (model_pruning_id) REFERENCES model(id) ON DELETE SET NULL,
  CONSTRAINT fk_eval_user    FOREIGN KEY (dijalankan_oleh)  REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE riwayat_klasifikasi (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id      INT UNSIGNED NOT NULL,
  penyakit_id      INT UNSIGNED NOT NULL,
  model_id         INT UNSIGNED NULL,
  aturan_id        INT UNSIGNED NULL,
  curah_hujan      VARCHAR(30) NOT NULL,
  luas_terdampak   VARCHAR(30) NOT NULL,
  jarak_tanam      VARCHAR(30) NOT NULL,
  fase_pertumbuhan VARCHAR(30) NOT NULL,
  kelas_hasil      ENUM('Tinggi','Sedang','Rendah') NOT NULL,
  aturan_teks      VARCHAR(500) NOT NULL,    -- snapshot, tetap terbaca walau model dihapus
  waktu            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rw_user     FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
  CONSTRAINT fk_rw_penyakit FOREIGN KEY (penyakit_id) REFERENCES penyakit(id) ON DELETE RESTRICT,
  CONSTRAINT fk_rw_model    FOREIGN KEY (model_id)    REFERENCES model(id) ON DELETE SET NULL,
  CONSTRAINT fk_rw_aturan   FOREIGN KEY (aturan_id)   REFERENCES aturan_pohon(id) ON DELETE SET NULL,
  INDEX idx_rw_user_waktu (pengguna_id, waktu)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- data awal
INSERT INTO atribut (kode, kolom, nama_atribut, satuan, petunjuk, urutan) VALUES
('A1','curah_hujan','Curah hujan dalam satu minggu','mm/minggu',
 'Jumlahkan curah hujan harian 7 hari terakhir (data BMKG/penakar hujan).',1),
('A2','luas_terdampak','Luas kebun terdampak','% tanaman',
 'Jumlah tanaman bergejala dibagi jumlah seluruh tanaman di kebun, dikali 100.',2),
('A3','jarak_tanam','Jarak antartanaman','meter',
 'Ukur jarak rata-rata antarbatang pisang dalam satu baris.',3),
('A4','fase_pertumbuhan','Fase pertumbuhan',NULL,
 'Pilih fase sebagian besar tanaman di area terdampak.',4),
('A5','penyakit_id','Penyakit',NULL,'Pilih penyakit yang ditemukan.',5);

INSERT INTO nilai_atribut (atribut_id, nilai, batas_bawah, batas_atas, keterangan, urutan) VALUES
(1,'Rendah',NULL,30,'< 30 mm per minggu',1),
(1,'Sedang',30,50,'30 – 50 mm per minggu',2),
(1,'Tinggi',50,NULL,'> 50 mm per minggu',3),
(2,'Sempit',NULL,25,'≤ 25% tanaman bergejala',1),
(2,'Sedang',25,50,'> 25 – 50% tanaman bergejala',2),
(2,'Luas',50,NULL,'> 50% tanaman bergejala',3),
(3,'Rapat',NULL,2.5,'< 2,5 m',1),
(3,'Sedang',2.5,3,'2,5 – 3 m',2),
(3,'Renggang',3,NULL,'> 3 m',3),
(4,'Vegetatif',NULL,NULL,'Tanaman masih berupa tunas, belum berbuah',1),
(4,'Generatif Awal',NULL,NULL,'Tanaman mulai berbuah (keluar jantung)',2),
(4,'Menjelang Panen',NULL,NULL,'Buah mendekati masa panen',3);

INSERT INTO penyakit (nama_penyakit, nama_latin, deskripsi) VALUES
('Sigatoka','Pseudocercospora fijiensis / P. musae','Bercak daun bergaris kuning hingga cokelat kehitaman; daun dapat mengering dan gugur lebih awal.'),
('Pestalotiopsis','Pestalotiopsis spp.','Bercak cokelat kehitaman tidak beraturan, sering dari tepi daun.'),
('Cordana','Cordana musae','Bercak besar oval cokelat pucat dengan tepi kuning.');

-- Akun admin awal: username admin / password admin123 (wajib diganti setelah login pertama).
-- Hash dibuat dengan password_hash('admin123', PASSWORD_DEFAULT); buat ulang lewat backend/database/seed.php.
