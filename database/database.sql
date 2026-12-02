-- =====================================================================
-- database.sql  |  Sistem Informasi Layanan BK & Pelanggaran Siswa
-- Mata Pelajaran : Pemrograman Web (XI PPLG 1)
-- Penyusun       : Mohammad Adlu Al Ikrom
-- Engine         : MySQL 5.7+ / MariaDB 10.2+ (InnoDB, utf8mb4)
-- =====================================================================
-- Cukup import SATU file ini (sudah termasuk bukti_siswa & laporan_pelanggaran).
-- Akun uji (password di-hash dengan password_hash / bcrypt):
--   gurubk     / gurubk123   -> role admin_bk
--   walikelas1 / wali123     -> role wali_kelas
--   siswa001..003 / siswa123 -> role siswa
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_bk_siswa
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_bk_siswa;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS laporan_pelanggaran, bukti_siswa, konseling, sanksi, catatan_poin, siswa, kelas,
                     jenis_poin, pengaturan_sp, users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. users -------------------------------------------------------------
CREATE TABLE users (
  id_user       INT(11)      NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password      VARCHAR(255) NOT NULL,
  nama_lengkap  VARCHAR(100) NOT NULL,
  role          ENUM('admin_bk','wali_kelas','siswa') NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

-- 2. kelas -------------------------------------------------------------
CREATE TABLE kelas (
  id_kelas       INT(11)     NOT NULL AUTO_INCREMENT,
  nama_kelas     VARCHAR(30) NOT NULL,
  tahun_ajaran   VARCHAR(9)  NOT NULL,
  id_wali_kelas  INT(11)     DEFAULT NULL,
  PRIMARY KEY (id_kelas),
  CONSTRAINT fk_kelas_wali FOREIGN KEY (id_wali_kelas)
    REFERENCES users (id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. siswa -------------------------------------------------------------
CREATE TABLE siswa (
  id_siswa       INT(11)      NOT NULL AUTO_INCREMENT,
  id_user        INT(11)      NOT NULL,
  id_kelas       INT(11)      NOT NULL,
  nis            VARCHAR(20)  NOT NULL,
  nama_siswa     VARCHAR(100) NOT NULL,
  jenis_kelamin  ENUM('L','P') NOT NULL,
  nama_ortu      VARCHAR(100) DEFAULT NULL,
  no_hp_ortu     VARCHAR(15)  DEFAULT NULL,
  total_poin     INT(11)      NOT NULL DEFAULT 100,
  PRIMARY KEY (id_siswa),
  UNIQUE KEY uq_siswa_nis (nis),
  UNIQUE KEY uq_siswa_user (id_user),
  CONSTRAINT fk_siswa_user FOREIGN KEY (id_user)
    REFERENCES users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_siswa_kelas FOREIGN KEY (id_kelas)
    REFERENCES kelas (id_kelas) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. jenis_poin (master pelanggaran & prestasi) ------------------------
CREATE TABLE jenis_poin (
  id_jenis    INT(11)      NOT NULL AUTO_INCREMENT,
  nama_jenis  VARCHAR(100) NOT NULL,
  kategori    ENUM('pelanggaran','prestasi') NOT NULL,
  poin        INT(11)      NOT NULL,
  PRIMARY KEY (id_jenis),
  CONSTRAINT chk_jenis_poin CHECK (poin > 0)
) ENGINE=InnoDB;

-- 5. catatan_poin (transaksi pelanggaran / prestasi) -------------------
CREATE TABLE catatan_poin (
  id_catatan  INT(11)  NOT NULL AUTO_INCREMENT,
  id_siswa    INT(11)  NOT NULL,
  id_jenis    INT(11)  NOT NULL,
  id_pencatat INT(11)  NOT NULL,
  tanggal     DATE     NOT NULL,
  keterangan  VARCHAR(255) DEFAULT NULL,
  poin_efek   INT(11)  NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_catatan),
  KEY idx_catatan_tanggal (tanggal),
  CONSTRAINT fk_catatan_siswa FOREIGN KEY (id_siswa)
    REFERENCES siswa (id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_catatan_jenis FOREIGN KEY (id_jenis)
    REFERENCES jenis_poin (id_jenis) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_catatan_pencatat FOREIGN KEY (id_pencatat)
    REFERENCES users (id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5b. bukti_siswa (bukti prestasi berupa foto, perlu konfirmasi Guru BK) ---
CREATE TABLE IF NOT EXISTS bukti_siswa (
  id_bukti    INT(11)      NOT NULL AUTO_INCREMENT,
  id_siswa    INT(11)      NOT NULL,
  id_jenis    INT(11)      NOT NULL,
  tanggal     DATE         NOT NULL,
  keterangan  VARCHAR(255) NOT NULL,
  foto        VARCHAR(100) NOT NULL,
  status      ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_bk  VARCHAR(255) DEFAULT NULL,
  id_guru_bk  INT(11)      DEFAULT NULL,
  id_catatan  INT(11)      DEFAULT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diproses_at DATETIME     DEFAULT NULL,
  PRIMARY KEY (id_bukti),
  KEY idx_bukti_status (status),
  CONSTRAINT fk_bukti_siswa FOREIGN KEY (id_siswa)
    REFERENCES siswa (id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_bukti_jenis FOREIGN KEY (id_jenis)
    REFERENCES jenis_poin (id_jenis) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_bukti_guru FOREIGN KEY (id_guru_bk)
    REFERENCES users (id_user) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_bukti_catatan FOREIGN KEY (id_catatan)
    REFERENCES catatan_poin (id_catatan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5c. laporan_pelanggaran (laporan siswa / catatan langsung Guru BK) ---
CREATE TABLE laporan_pelanggaran (
  id_laporan INT NOT NULL AUTO_INCREMENT,
  id_pelapor INT DEFAULT NULL,
  id_siswa INT NOT NULL,
  id_jenis INT NOT NULL,
  id_guru_bk INT DEFAULT NULL,
  id_catatan INT DEFAULT NULL,
  tanggal DATE NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  foto VARCHAR(100) DEFAULT NULL,
  sumber ENUM('laporan_siswa','catatan_guru') NOT NULL DEFAULT 'laporan_siswa',
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_bk VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diproses_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id_laporan),
  KEY idx_laporan_status (status),
  KEY idx_laporan_tanggal (tanggal),
  CONSTRAINT fk_lp_pelapor FOREIGN KEY (id_pelapor) REFERENCES siswa(id_siswa) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_lp_siswa FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_lp_jenis FOREIGN KEY (id_jenis) REFERENCES jenis_poin(id_jenis) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_lp_guru FOREIGN KEY (id_guru_bk) REFERENCES users(id_user) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_lp_catatan FOREIGN KEY (id_catatan) REFERENCES catatan_poin(id_catatan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. pengaturan_sp (ambang poin tiap tingkat SP) -----------------------
CREATE TABLE pengaturan_sp (
  id_pengaturan INT(11)     NOT NULL AUTO_INCREMENT,
  tingkat_sp    ENUM('SP1','SP2','SP3') NOT NULL,
  batas_poin    INT(11)     NOT NULL,
  keterangan    VARCHAR(150) DEFAULT NULL,
  PRIMARY KEY (id_pengaturan),
  UNIQUE KEY uq_pengaturan_tingkat (tingkat_sp)
) ENGINE=InnoDB;

-- 7. sanksi (riwayat sanksi / SP) --------------------------------------
CREATE TABLE sanksi (
  id_sanksi      INT(11) NOT NULL AUTO_INCREMENT,
  id_siswa       INT(11) NOT NULL,
  id_catatan     INT(11) DEFAULT NULL,
  tingkat_sp     ENUM('SP1','SP2','SP3') NOT NULL,
  total_poin     INT(11) NOT NULL,
  tanggal_terbit DATE    NOT NULL,
  keterangan     VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_sanksi),
  CONSTRAINT fk_sanksi_siswa FOREIGN KEY (id_siswa)
    REFERENCES siswa (id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_sanksi_catatan FOREIGN KEY (id_catatan)
    REFERENCES catatan_poin (id_catatan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. konseling (pengajuan & jadwal konseling) --------------------------
CREATE TABLE konseling (
  id_konseling  INT(11) NOT NULL AUTO_INCREMENT,
  id_siswa      INT(11) NOT NULL,
  id_pengaju    INT(11) NOT NULL,
  id_guru_bk    INT(11) DEFAULT NULL,
  tanggal       DATE    NOT NULL,
  jam           TIME    NOT NULL,
  topik         VARCHAR(150) NOT NULL,
  status        ENUM('menunggu','disetujui','ditolak','selesai') NOT NULL DEFAULT 'menunggu',
  catatan_bk    VARCHAR(255) DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_konseling),
  CONSTRAINT fk_konseling_siswa FOREIGN KEY (id_siswa)
    REFERENCES siswa (id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_konseling_pengaju FOREIGN KEY (id_pengaju)
    REFERENCES users (id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_konseling_bk FOREIGN KEY (id_guru_bk)
    REFERENCES users (id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DATA SAMPEL
-- =====================================================================
INSERT INTO users (id_user, username, password, nama_lengkap, role) VALUES
(1, 'gurubk',     '$2y$10$NQ38j26X.uD1Ol9QKKTKGOuv4BbpXJyhUgStUjaaVzvDHsGGbTSWC', 'Guru BK Demo', 'admin_bk'),
(2, 'walikelas1', '$2y$10$7ds.jH/s3vQrYxVEmi8YHuNMHkG28O0aEMtSNgbjmYLzNe0UgtVQO', 'Wali Kelas XI PPLG 1', 'wali_kelas'),
(3, 'siswa001',   '$2y$10$csBCISfj0U4gyQdShf56/.I0KfOZSdGcf5txgDftsB9t3Fzlxu0eu', 'Ahmad Fauzi', 'siswa'),
(4, 'siswa002',   '$2y$10$csBCISfj0U4gyQdShf56/.I0KfOZSdGcf5txgDftsB9t3Fzlxu0eu', 'Siti Nurhaliza', 'siswa'),
(5, 'siswa003',   '$2y$10$csBCISfj0U4gyQdShf56/.I0KfOZSdGcf5txgDftsB9t3Fzlxu0eu', 'Budi Santoso', 'siswa');

INSERT INTO kelas (id_kelas, nama_kelas, tahun_ajaran, id_wali_kelas) VALUES
(1, 'XI PPLG 1', '2026/2027', 2);

INSERT INTO siswa (id_siswa, id_user, id_kelas, nis, nama_siswa, jenis_kelamin, nama_ortu, no_hp_ortu, total_poin) VALUES
(1, 3, 1, '2526001', 'Ahmad Fauzi',    'L', 'Bapak Fauzan',  '081234567801', 90),
(2, 4, 1, '2526002', 'Siti Nurhaliza', 'P', 'Ibu Nurlela',   '081234567802', 115),
(3, 5, 1, '2526003', 'Budi Santoso',   'L', 'Bapak Santoso', '081234567803', 60);

INSERT INTO jenis_poin (id_jenis, nama_jenis, kategori, poin) VALUES
(1, 'Terlambat masuk sekolah',               'pelanggaran', 5),
(2, 'Tidak memakai seragam sesuai ketentuan','pelanggaran', 5),
(3, 'Tidak masuk tanpa keterangan (alpa)',   'pelanggaran', 10),
(4, 'Merokok di lingkungan sekolah',         'pelanggaran', 25),
(5, 'Berkelahi',                             'pelanggaran', 30),
(6, 'Juara lomba tingkat sekolah',           'prestasi',    10),
(7, 'Juara lomba tingkat kabupaten/kota',    'prestasi',    20),
(8, 'Juara lomba tingkat provinsi',          'prestasi',    30);

INSERT INTO pengaturan_sp (id_pengaturan, tingkat_sp, batas_poin, keterangan) VALUES
(1, 'SP1', 75, 'Poin <= 75: Surat Peringatan 1'),
(2, 'SP2', 50, 'Poin <= 50: Surat Peringatan 2'),
(3, 'SP3', 25, 'Poin <= 25: Surat Peringatan 3 / panggilan orang tua');

INSERT INTO catatan_poin (id_catatan, id_siswa, id_jenis, id_pencatat, tanggal, keterangan, poin_efek) VALUES
(1, 1, 1, 1, '2026-09-14', 'Terlambat 15 menit',                  -5),
(2, 1, 2, 1, '2026-09-21', 'Tidak memakai dasi',                  -5),
(3, 2, 7, 1, '2026-09-10', 'Juara 2 lomba web design tingkat kota', 20),
(4, 2, 1, 1, '2026-09-28', 'Terlambat 10 menit',                  -5),
(5, 3, 1, 1, '2026-09-07', 'Terlambat 20 menit',                  -5),
(6, 3, 3, 1, '2026-09-15', 'Tidak masuk tanpa keterangan 1 hari', -10),
(7, 3, 4, 1, '2026-10-05', 'Kedapatan merokok di belakang kantin', -25);

INSERT INTO sanksi (id_sanksi, id_siswa, id_catatan, tingkat_sp, total_poin, tanggal_terbit, keterangan) VALUES
(1, 3, 7, 'SP1', 60, '2026-10-05', 'Poin turun di bawah batas SP1 (75)');

INSERT INTO konseling (id_konseling, id_siswa, id_pengaju, id_guru_bk, tanggal, jam, topik, status, catatan_bk) VALUES
(1, 1, 3, 1,    '2026-10-12', '10:00:00', 'Sering terlambat karena jarak rumah jauh', 'disetujui', 'Silakan hadir di ruang BK.'),
(2, 3, 5, NULL, '2026-10-26', '09:30:00', 'Konsultasi setelah menerima SP1',           'menunggu',  NULL);

INSERT INTO laporan_pelanggaran (id_laporan, id_pelapor, id_siswa, id_jenis, tanggal, keterangan, sumber, status) VALUES
(1, 1, 3, 2, '2026-11-10', 'Tidak memakai seragam sesuai ketentuan saat upacara', 'laporan_siswa', 'menunggu');

-- =====================================================================
-- CONTOH QUERY (JOIN, GROUP BY, WHERE) untuk rekap poin
-- =====================================================================
-- SELECT s.nama_siswa, k.nama_kelas,
--        SUM(CASE WHEN c.poin_efek < 0 THEN -c.poin_efek ELSE 0 END) AS total_pelanggaran,
--        SUM(CASE WHEN c.poin_efek > 0 THEN  c.poin_efek ELSE 0 END) AS total_prestasi
-- FROM siswa s
-- INNER JOIN kelas k        ON k.id_kelas = s.id_kelas
-- LEFT  JOIN catatan_poin c ON c.id_siswa = s.id_siswa
--                          AND c.tanggal BETWEEN '2026-09-01' AND '2026-10-31'
-- WHERE k.id_kelas = 1
-- GROUP BY s.id_siswa, s.nama_siswa, k.nama_kelas;
