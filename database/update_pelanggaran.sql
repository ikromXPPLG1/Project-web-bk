-- Tambahan modul laporan dan pencatatan pelanggaran.
-- Jalankan pada database db_bk_siswa melalui phpMyAdmin > SQL.
USE db_bk_siswa;

CREATE TABLE IF NOT EXISTS laporan_pelanggaran (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
